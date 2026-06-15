<?php

declare(strict_types=1);

namespace Brightcove\Auth;

use Brightcove\Account;
use Brightcove\Exceptions\AuthenticationException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\SimpleCache\CacheException;
use Psr\SimpleCache\CacheInterface;

/**
 * Manages the OAuth client-credentials token lifecycle for a single account.
 *
 * Tokens are cached in memory and refreshed automatically when expired. If a
 * PSR-16 cache is supplied, tokens are also persisted across PHP requests so
 * long-running sites avoid re-authenticating on every page load.
 */
final class OAuthClient
{
    private const OAUTH_ENDPOINT = 'https://oauth.brightcove.com/v4/access_token';

    private ?AccessToken $token = null;
    private readonly Client $http;

    public function __construct(
        private readonly Account $account,
        ?Client $http = null,
        private readonly ?CacheInterface $cache = null,
        private readonly ?string $cacheKey = null,
    ) {
        $this->http = $http ?? new Client(['http_errors' => false]);
    }

    /**
     * Returns a valid (non-expired) access token, fetching a new one if needed.
     */
    public function getToken(): AccessToken
    {
        if ($this->token !== null && !$this->token->isExpired()) {
            return $this->token;
        }

        $cached = $this->loadFromCache();
        if ($cached !== null && !$cached->isExpired()) {
            return $this->token = $cached;
        }

        $this->token = $this->fetchToken();
        $this->storeInCache($this->token);

        return $this->token;
    }

    private function loadFromCache(): ?AccessToken
    {
        if ($this->cache === null || $this->cacheKey === null) {
            return null;
        }
        try {
            $value = $this->cache->get($this->cacheKey);
        } catch (CacheException) {
            return null;
        }
        return $value instanceof AccessToken ? $value : null;
    }

    private function storeInCache(AccessToken $token): void
    {
        if ($this->cache === null || $this->cacheKey === null) {
            return;
        }
        $ttl = $token->getRemainingLifetime();
        if ($ttl <= 0) {
            return;
        }
        try {
            $this->cache->set($this->cacheKey, $token, $ttl);
        } catch (CacheException) {
            // Cache write failures are non-fatal; fall back to in-memory only.
        }
    }

    private function fetchToken(): AccessToken
    {
        $credentials = base64_encode($this->account->clientId . ':' . $this->account->clientSecret);

        try {
            $response = $this->http->post(self::OAUTH_ENDPOINT, [
                'headers' => [
                    'Authorization' => 'Basic ' . $credentials,
                    'Content-Type'  => 'application/x-www-form-urlencoded',
                ],
                'form_params' => [
                    'grant_type' => 'client_credentials',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new AuthenticationException(
                'Failed to reach the Brightcove OAuth endpoint: ' . $e->getMessage(),
                previous: $e,
            );
        }

        $body = json_decode((string) $response->getBody(), true);

        if (!is_array($body)) {
            throw new AuthenticationException('Unexpected OAuth response: non-JSON body.');
        }

        if (isset($body['error'])) {
            $msg = $body['error_description'] ?? $body['error'];
            throw new AuthenticationException("OAuth error: {$msg}");
        }

        return new AccessToken(
            accessToken: (string) $body['access_token'],
            tokenType:   (string) $body['token_type'],
            expiresIn:   (int) $body['expires_in'],
        );
    }
}
