<?php

declare(strict_types=1);

namespace Brightcove;

use Brightcove\Analytics\AnalyticsApi;
use Brightcove\Cms\CmsApi;
use Brightcove\Experiences\ExperiencesApi;
use Brightcove\Http\ApiClient;
use Brightcove\Ingest\IngestApi;
use Brightcove\Live\LiveApi;
use Brightcove\Players\PlayersApi;
use Brightcove\Playback\PlaybackApi;
use Brightcove\Sites\SitesApi;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Main entry point.  Wires all API namespaces together around shared auth/HTTP infrastructure.
 *
 * Usage:
 *   $bc = new BrightcoveClient(
 *       accountId:    '12345',
 *       clientId:     'my-client-id',
 *       clientSecret: 'my-client-secret',
 *   );
 *   $bc->cms->videos->list(['limit' => 10]);
 *   $bc->analytics->query(['dimensions' => 'video', 'from' => '-30d']);
 *   $bc->ingest->ingest('video-id', ['profile' => 'multi-platform-standard-static', 'master' => ['url' => '...']]);
 *   $bc->playback->getVideo('video-id');
 */
final class BrightcoveClient
{
    public readonly CmsApi $cms;
    public readonly AnalyticsApi $analytics;
    public readonly IngestApi $ingest;
    public readonly PlaybackApi $playback;
    public readonly PlayersApi $players;
    public readonly ExperiencesApi $experiences;
    public readonly SitesApi $sites;
    public readonly LiveApi $live;

    private ApiClient $apiClient;

    /** @var array<string, Account> */
    private array $accounts = [];

    private string $defaultAccountName;

    /**
     * @param array{
     *     retry?: bool,
     *     cache?: CacheInterface|null,
     *     timeout?: int|null,
     *     playbackPolicyKey?: string|null,
     *     tokenCache?: CacheInterface|null,
     *     httpClient?: ClientInterface|null,
     *     requestFactory?: RequestFactoryInterface|null,
     *     streamFactory?: StreamFactoryInterface|null,
     *     uriFactory?: UriFactoryInterface|null,
     * } $options
     *
     * `cache` caches HTTP GET responses; `tokenCache` persists OAuth access
     * tokens across PHP requests. They can be the same instance or distinct.
     *
     * `httpClient` (PSR-18) and the PSR-17 `requestFactory`/`streamFactory`/
     * `uriFactory` let a host inject its own transport — e.g. a WordPress
     * adapter over wp_remote_request(). All default to Guzzle when omitted.
     */
    public function __construct(
        string $accountId,
        string $clientId,
        string $clientSecret,
        string $defaultAccountName = 'DEFAULT',
        array $options = [],
    ) {
        $this->defaultAccountName = $defaultAccountName;

        $account = new Account($accountId, $clientId, $clientSecret, $defaultAccountName);
        $this->accounts[$defaultAccountName] = $account;

        $this->apiClient = new ApiClient(
            accounts: $this->accounts,
            defaultAccountName: $this->defaultAccountName,
            retry: $options['retry'] ?? false,
            cache: $options['cache'] ?? null,
            defaultTimeout: $options['timeout'] ?? null,
            httpClient: $options['httpClient'] ?? null,
            tokenCache: $options['tokenCache'] ?? null,
            requestFactory: $options['requestFactory'] ?? null,
            streamFactory: $options['streamFactory'] ?? null,
            uriFactory: $options['uriFactory'] ?? null,
        );

        $this->cms         = new CmsApi($this->apiClient);
        $this->analytics   = new AnalyticsApi($this->apiClient);
        $this->ingest      = new IngestApi($this->apiClient);
        $this->playback    = new PlaybackApi($this->apiClient, $options['playbackPolicyKey'] ?? null);
        $this->players     = new PlayersApi($this->apiClient);
        $this->experiences = new ExperiencesApi($this->apiClient);
        $this->sites       = new SitesApi($this->apiClient);
        $this->live        = new LiveApi($this->apiClient);
    }

    /**
     * Register a second (or third, …) set of credentials so any API call can
     * target it via the `account` option.
     */
    public function addAccount(
        string $name,
        string $accountId,
        string $clientId,
        string $clientSecret,
    ): void {
        $account = new Account($accountId, $clientId, $clientSecret, $name);
        $this->accounts[$name] = $account;
        $this->apiClient->registerAccount($account);
    }

    /**
     * Returns a valid (non-expired) access token for the named account.
     * Useful when another Brightcove API (e.g. Dynamic Ingest) needs a token
     * obtained outside this library.
     */
    public function getAccessToken(?string $accountName = null): string
    {
        return $this->apiClient->getAccessToken($accountName)->accessToken;
    }

    /**
     * Seconds remaining until the named account's current access token expires.
     *
     * Useful when mirroring the token into a separate cache (e.g. a legacy
     * key/value store) and matching the TTL.
     */
    public function getAccessTokenLifetime(?string $accountName = null): int
    {
        return $this->apiClient->getAccessToken($accountName)->getRemainingLifetime();
    }
}
