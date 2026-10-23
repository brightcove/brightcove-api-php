<?php

declare(strict_types=1);

namespace Brightcove\Tests\Auth;

use Brightcove\Auth\AccessToken;
use Brightcove\Auth\OAuthClient;
use Brightcove\Tests\ApiTestCase;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use Psr\SimpleCache\CacheException;
use Psr\SimpleCache\CacheInterface;

/**
 * Covers the optional PSR-16 token cache wired into OAuthClient. Plain
 * in-memory and HTTP behavior is covered by OAuthClientTest.
 */
final class OAuthClientCacheTest extends ApiTestCase
{
    private const CACHE_KEY = 'token-key';

    private function makeClient(CacheInterface $cache, Response ...$responses): array
    {
        $mockHandler = new MockHandler($responses);
        $http        = new GuzzleClient(['handler' => HandlerStack::create($mockHandler)]);
        $oauthClient = new OAuthClient($this->testAccount(), $http, cache: $cache, cacheKey: self::CACHE_KEY);

        return [$oauthClient, $mockHandler];
    }

    private function inMemoryCache(): CacheInterface
    {
        return new class () implements CacheInterface {
            /** @var array<string, mixed> */
            public array $store = [];
            public int $setCalls = 0;

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->store[$key] ?? $default;
            }

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                $this->setCalls++;
                $this->store[$key] = $value;
                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->store[$key]);
                return true;
            }

            public function clear(): bool
            {
                $this->store = [];
                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                $out = [];
                foreach ($keys as $k) {
                    $out[$k] = $this->store[$k] ?? $default;
                }
                return $out;
            }

            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                foreach ($values as $k => $v) {
                    $this->set($k, $v, $ttl);
                }
                return true;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                foreach ($keys as $k) {
                    unset($this->store[$k]);
                }
                return true;
            }

            public function has(string $key): bool
            {
                return array_key_exists($key, $this->store);
            }
        };
    }

    // -------------------------------------------------------------------------

    #[Test]
    public function cacheHitReturnsTokenWithoutHttpCall(): void
    {
        $cache = $this->inMemoryCache();
        $cache->store[self::CACHE_KEY] = new AccessToken('cached-token', 'Bearer', 300);

        [$client, $handler] = $this->makeClient($cache);

        $token = $client->getToken();

        $this->assertSame('cached-token', $token->accessToken);
        $this->assertSame(0, $handler->count(), 'No HTTP call should have been made on cache hit');
    }

    #[Test]
    public function cacheMissFetchesAndWritesToCache(): void
    {
        $cache = $this->inMemoryCache();
        [$client] = $this->makeClient($cache, $this->tokenResponse());

        $token = $client->getToken();

        $this->assertSame('test-access-token', $token->accessToken);
        $this->assertSame(1, $cache->setCalls);
        $this->assertSame($token, $cache->store[self::CACHE_KEY]);
    }

    #[Test]
    public function expiredCachedTokenTriggersFetch(): void
    {
        $cache = $this->inMemoryCache();
        $cache->store[self::CACHE_KEY] = new AccessToken('stale', 'Bearer', 0);

        [$client] = $this->makeClient($cache, $this->tokenResponse());

        $token = $client->getToken();

        $this->assertSame('test-access-token', $token->accessToken);
        $this->assertSame($token, $cache->store[self::CACHE_KEY]);
    }

    #[Test]
    public function cacheGetFailureFallsBackToHttpFetch(): void
    {
        $cache = new class () implements CacheInterface {
            public function get(string $key, mixed $default = null): mixed
            {
                throw new class ('boom') extends \RuntimeException implements CacheException {};
            }
            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                return true;
            }
            public function delete(string $key): bool
            {
                return true;
            }
            public function clear(): bool
            {
                return true;
            }
            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                return [];
            }
            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                return true;
            }
            public function deleteMultiple(iterable $keys): bool
            {
                return true;
            }
            public function has(string $key): bool
            {
                return false;
            }
        };

        [$client] = $this->makeClient($cache, $this->tokenResponse());

        $token = $client->getToken();

        $this->assertSame('test-access-token', $token->accessToken);
    }

    #[Test]
    public function cacheSetFailureDoesNotBreakGetToken(): void
    {
        $cache = new class () implements CacheInterface {
            public function get(string $key, mixed $default = null): mixed
            {
                return null;
            }
            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                throw new class ('boom') extends \RuntimeException implements CacheException {};
            }
            public function delete(string $key): bool
            {
                return true;
            }
            public function clear(): bool
            {
                return true;
            }
            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                return [];
            }
            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                return true;
            }
            public function deleteMultiple(iterable $keys): bool
            {
                return true;
            }
            public function has(string $key): bool
            {
                return false;
            }
        };

        [$client] = $this->makeClient($cache, $this->tokenResponse());

        $token = $client->getToken();

        $this->assertSame('test-access-token', $token->accessToken);
    }

    #[Test]
    public function inMemoryCacheBeatsPsrCacheOnRepeatedCalls(): void
    {
        $cache = $this->inMemoryCache();
        [$client, $handler] = $this->makeClient($cache, $this->tokenResponse());

        $first  = $client->getToken();
        $second = $client->getToken();

        $this->assertSame($first, $second, 'Same in-memory token should be returned');
        $this->assertSame(0, $handler->count(), 'Only one HTTP call expected for two getToken() invocations');
        $this->assertSame(1, $cache->setCalls, 'Cache should be written once');
    }
}
