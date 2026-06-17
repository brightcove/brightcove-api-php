<?php

declare(strict_types=1);

namespace Brightcove\Http;

use Brightcove\Account;
use Brightcove\Auth\AccessToken;
use Brightcove\Auth\OAuthClient;
use Brightcove\Exceptions\BrightcoveException;
use Brightcove\Exceptions\ConnectionException;
use Brightcove\Exceptions\RateLimitException;
use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Low-level HTTP client shared by all API namespaces.
 *
 * Responsibilities:
 *  - Bearer-token injection (auto-refreshed via OAuthClient)
 *  - Optional PSR-16 response caching for GET requests
 *  - Exponential-backoff retry on HTTP 429 (when retry is enabled)
 *  - Uniform ApiResponse wrapping
 *  - Surfacing Brightcove API errors as typed exceptions
 *
 * Transport is a PSR-18 {@see ClientInterface}; requests are built with PSR-17
 * factories. Both default to Guzzle, but a host can inject its own — e.g. a
 * WordPress adapter wrapping wp_remote_request() — to reuse the host's HTTP
 * stack (proxy config, filters, VIP-safe wrappers, …).
 *
 * Per-request timeout is honoured when the transport is a native Guzzle client
 * (PSR-18 sendRequest() carries no options). A custom PSR-18 client is expected
 * to manage its own timeout.
 */
final class ApiClient implements ApiClientInterface
{
    private const MAX_RETRIES = 5;

    private readonly ClientInterface $httpClient;
    private readonly RequestFactoryInterface $requestFactory;
    private readonly StreamFactoryInterface $streamFactory;
    private readonly UriFactoryInterface $uriFactory;

    /** @var array<string, Account> */
    private array $accounts;

    /** @var array<string, OAuthClient> */
    private array $oauthClients = [];

    public function __construct(
        array $accounts,
        private readonly string $defaultAccountName,
        private readonly bool $retry = false,
        private readonly ?CacheInterface $cache = null,
        private readonly ?int $defaultTimeout = null,
        ?ClientInterface $httpClient = null,
        private readonly ?CacheInterface $tokenCache = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        ?UriFactoryInterface $uriFactory = null,
    ) {
        // A single Guzzle HttpFactory satisfies all three PSR-17 factory
        // interfaces; only built if any factory was not supplied.
        $factory = ($requestFactory === null || $streamFactory === null || $uriFactory === null)
            ? new HttpFactory()
            : null;

        $this->httpClient     = $httpClient ?? new \GuzzleHttp\Client();
        $this->requestFactory = $requestFactory ?? $factory;
        $this->streamFactory  = $streamFactory ?? $factory;
        $this->uriFactory     = $uriFactory ?? $factory;

        $this->accounts = $accounts;

        foreach ($accounts as $name => $account) {
            $this->oauthClients[$name] = $this->buildOAuthClient($account);
        }
    }

    /**
     * Called by BrightcoveClient::addAccount() after construction.
     */
    public function registerAccount(Account $account): void
    {
        $this->accounts[$account->name]     = $account;
        $this->oauthClients[$account->name] = $this->buildOAuthClient($account);
    }

    private function buildOAuthClient(Account $account): OAuthClient
    {
        return new OAuthClient(
            account: $account,
            httpClient: $this->httpClient,
            requestFactory: $this->requestFactory,
            streamFactory: $this->streamFactory,
            cache: $this->tokenCache,
            cacheKey: $this->tokenCache !== null ? self::buildTokenCacheKey($account) : null,
        );
    }

    private static function buildTokenCacheKey(Account $account): string
    {
        // Hash includes accountId+clientId so distinct credentials never share a slot,
        // even if two accounts share the same name across installs.
        return 'brightcove_oauth_token_' . substr(
            hash('sha256', $account->accountId . '|' . $account->clientId),
            0,
            32,
        );
    }

    public function getAccount(?string $name = null): Account
    {
        $name ??= $this->defaultAccountName;

        if (!isset($this->accounts[$name])) {
            throw new \InvalidArgumentException("Account '{$name}' is not registered.");
        }

        return $this->accounts[$name];
    }

    /**
     * Returns a valid access token for the named account (or default).
     */
    public function getAccessToken(?string $accountName = null): AccessToken
    {
        $name = $accountName ?? $this->defaultAccountName;
        return $this->resolveOAuthClient($name)->getToken();
    }

    /**
     * Execute an HTTP request against any Brightcove API endpoint.
     *
     * @param array<string, mixed>  $queryParams  Appended as URL query string (GET/DELETE)
     * @param mixed                 $body         Serialised as JSON (POST/PATCH/PUT)
     * @param array<string, string> $authHeaders   Replaces the OAuth Bearer header when non-empty
     *                                              (e.g. ["Authorization" => "BCOV-Policy …"]
     *                                               or ["X-API-KEY" => "..."])
     */
    public function request(
        string $method,
        string $url,
        array $queryParams = [],
        mixed $body = null,
        ?string $accountName = null,
        bool $useCache = true,
        ?int $timeout = null,
        array $authHeaders = [],
    ): ApiResponse {
        $accountName ??= $this->defaultAccountName;

        $cacheKey = null;
        if ($this->cache !== null && $useCache && $method === 'GET') {
            $cacheKey = $this->buildCacheKey($method, $url, $queryParams, $accountName);
            $cached   = $this->cache->get($cacheKey);

            if ($cached instanceof ApiResponse) {
                return new ApiResponse(
                    $cached->statusCode,
                    $cached->requestUrl,
                    $cached->requestMethod,
                    $cached->data,
                    cached: true,
                );
            }
        }

        $oauthClient = $this->resolveOAuthClient($accountName);
        $response    = $this->executeWithRetry(
            fn() => $this->doRequest($method, $url, $queryParams, $body, $oauthClient, $timeout, $authHeaders),
            attempt: 0,
        );

        if ($cacheKey !== null && $this->cache !== null) {
            $this->cache->set($cacheKey, $response);
        }

        return $response;
    }

    /**
     * @param array<string, string> $authHeaders
     */
    private function doRequest(
        string $method,
        string $url,
        array $queryParams,
        mixed $body,
        OAuthClient $oauthClient,
        ?int $timeout,
        array $authHeaders,
    ): ApiResponse {
        $uri = $this->uriFactory->createUri($url);
        if (!empty($queryParams)) {
            $uri = $uri->withQuery(http_build_query($queryParams));
        }

        $request = $this->requestFactory->createRequest($method, $uri)
            ->withHeader('Accept', 'application/json');

        if (empty($authHeaders)) {
            $request = $request->withHeader('Authorization', $oauthClient->getToken()->bearerHeader());
        } else {
            foreach ($authHeaders as $name => $value) {
                $request = $request->withHeader($name, $value);
            }
        }

        if ($body !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream((string) json_encode($body)));
        }

        $httpResponse = $this->send($request, $timeout);

        $statusCode   = $httpResponse->getStatusCode();
        $responseBody = $statusCode === 204 ? null : json_decode((string) $httpResponse->getBody(), true);

        if ($statusCode === 429) {
            throw new RateLimitException('Brightcove rate limit reached (HTTP 429).');
        }

        $this->assertNoApiError($responseBody);

        return new ApiResponse($statusCode, $url, $method, $responseBody);
    }

    /**
     * Dispatch a PSR-7 request through the transport.
     *
     * Native Guzzle clients accept per-request options, so the effective
     * timeout is applied there. Any other PSR-18 client is sent via the
     * options-free sendRequest() and is responsible for its own timeout.
     */
    private function send(\Psr\Http\Message\RequestInterface $request, ?int $timeout): \Psr\Http\Message\ResponseInterface
    {
        try {
            if ($this->httpClient instanceof GuzzleClientInterface) {
                return $this->httpClient->send($request, [
                    'timeout'     => $timeout ?? $this->defaultTimeout ?? 30,
                    'http_errors' => false,
                ]);
            }

            return $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface | GuzzleException $e) {
            throw new ConnectionException(
                'Unable to connect to Brightcove: ' . $e->getMessage(),
                previous: $e,
            );
        }
    }

    private function executeWithRetry(callable $fn, int $attempt): ApiResponse
    {
        try {
            return $fn();
        } catch (RateLimitException $e) {
            if (!$this->retry || $attempt >= self::MAX_RETRIES) {
                throw $e;
            }

            $delayMs = $attempt === 0
                ? (int) (1 + (mt_rand() / mt_getrandmax()) * 1000)
                : (int) (2 ** $attempt * 1000);

            error_log(sprintf(
                '[Brightcove] Rate limited. Retrying in %.2fs (attempt %d/%d).',
                $delayMs / 1000,
                $attempt + 1,
                self::MAX_RETRIES,
            ));

            usleep($delayMs * 1000);

            return $this->executeWithRetry($fn, $attempt + 1);
        }
    }

    /**
     * Translate Brightcove API error payloads into exceptions.
     */
    private function assertNoApiError(mixed $body): void
    {
        if (!is_array($body)) {
            return;
        }

        // Single-error object: { "error": "...", "error_description": "..." }
        if (isset($body['error'])) {
            throw BrightcoveException::fromApiError(
                $body['error'],
                $body['error_description'] ?? '',
            );
        }

        // Array error format: [{ "error_code": "...", "message": "..." }]
        if (
            isset($body[0]) &&
            is_array($body[0]) &&
            isset($body[0]['error_code'])
        ) {
            throw BrightcoveException::fromApiError(
                $body[0]['error_code'],
                $body[0]['message'] ?? '',
            );
        }
    }

    private function resolveOAuthClient(string $name): OAuthClient
    {
        if (!isset($this->oauthClients[$name])) {
            throw new \InvalidArgumentException("Account '{$name}' is not registered.");
        }

        return $this->oauthClients[$name];
    }

    private function buildCacheKey(string $method, string $url, array $queryParams, string $accountName): string
    {
        return md5($accountName . $method . $url . json_encode($queryParams));
    }
}
