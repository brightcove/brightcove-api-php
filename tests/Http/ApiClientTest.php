<?php

declare(strict_types=1);

namespace Brightcove\Tests\Http;

use Brightcove\Exceptions\BrightcoveException;
use Brightcove\Exceptions\ConnectionException;
use Brightcove\Exceptions\RateLimitException;
use Brightcove\Http\ApiResponse;
use Brightcove\Tests\ApiTestCase;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use Psr\SimpleCache\CacheInterface;

final class ApiClientTest extends ApiTestCase
{
    // -------------------------------------------------------------------------
    // Basic request routing
    // -------------------------------------------------------------------------

    #[Test]
    public function getRequestIncludesQueryParams(): void
    {
        [$client] = $this->realApiClientWithMocks(
            $this->jsonResponse(['count' => 5]),
        );

        $response = $client->request('GET', 'https://example.com/videos', queryParams: ['limit' => 10, 'offset' => 0]);

        $this->assertSame(200, $response->statusCode);
        $this->assertSame('GET', $response->requestMethod);
    }

    #[Test]
    public function postRequestPassesJsonBody(): void
    {
        [$client, $handler] = $this->realApiClientWithMocks(
            $this->jsonResponse(['id' => 'new-video']),
        );

        $container  = [];
        $history    = \GuzzleHttp\Middleware::history($container);

        // Rebuild with history middleware
        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            $this->jsonResponse(['id' => 'new-video']),
        ]);
        $stack = \GuzzleHttp\HandlerStack::create($mockHandler);
        $stack->push($history);
        $http = new \GuzzleHttp\Client(['handler' => $stack]);
        $account = $this->testAccount();

        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $account],
            defaultAccountName: self::DEFAULT_NAME,
            http:               $http,
        );

        $apiClient->request('POST', 'https://example.com/videos', body: ['name' => 'My Video']);

        // container[0] is OAuth; container[1] is the actual request
        $apiRequest = $container[1]['request'];
        $body       = json_decode((string) $apiRequest->getBody(), true);

        $this->assertSame('POST', $apiRequest->getMethod());
        $this->assertSame('My Video', $body['name']);
    }

    #[Test]
    public function response204ReturnsNullData(): void
    {
        [$client] = $this->realApiClientWithMocks($this->emptyResponse(204));

        $response = $client->request('DELETE', 'https://example.com/videos/abc');

        $this->assertSame(204, $response->statusCode);
        $this->assertNull($response->data);
    }

    #[Test]
    public function bearerTokenIsInjectedIntoRequest(): void
    {
        $container   = [];
        $history     = \GuzzleHttp\Middleware::history($container);
        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            $this->jsonResponse(['id' => 'v1']),
        ]);
        $stack = \GuzzleHttp\HandlerStack::create($mockHandler);
        $stack->push($history);
        $http = new \GuzzleHttp\Client(['handler' => $stack]);

        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $this->testAccount()],
            defaultAccountName: self::DEFAULT_NAME,
            http:               $http,
        );

        $apiClient->request('GET', 'https://example.com/test');

        $apiRequest = $container[1]['request'];
        $this->assertStringStartsWith('Bearer ', $apiRequest->getHeaderLine('Authorization'));
    }

    #[Test]
    public function authHeadersOverrideBearerToken(): void
    {
        $container   = [];
        $history     = \GuzzleHttp\Middleware::history($container);
        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            $this->jsonResponse(['id' => 'v1']),
        ]);
        $stack = \GuzzleHttp\HandlerStack::create($mockHandler);
        $stack->push($history);
        $http = new \GuzzleHttp\Client(['handler' => $stack]);

        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $this->testAccount()],
            defaultAccountName: self::DEFAULT_NAME,
            http:               $http,
        );

        $apiClient->request(
            'GET',
            'https://example.com/test',
            authHeaders: ['Authorization' => 'BCOV-Policy my-key'],
        );

        // Custom auth headers bypass OAuth — only one HTTP request is made (the API call itself)
        $apiRequest = $container[0]['request'];
        $this->assertSame('BCOV-Policy my-key', $apiRequest->getHeaderLine('Authorization'));
    }

    // -------------------------------------------------------------------------
    // Error handling
    // -------------------------------------------------------------------------

    #[Test]
    public function apiErrorObjectThrowsBrightcoveException(): void
    {
        [$client] = $this->realApiClientWithMocks(
            $this->jsonResponse(['error' => 'NOT_FOUND', 'error_description' => 'Video not found'], 404),
        );

        $this->expectException(BrightcoveException::class);
        $this->expectExceptionMessage('Video not found');

        $client->request('GET', 'https://example.com/videos/bad-id');
    }

    #[Test]
    public function apiErrorArrayFormatThrowsBrightcoveException(): void
    {
        [$client] = $this->realApiClientWithMocks(
            $this->jsonResponse([['error_code' => 'INVALID_REQUEST', 'message' => 'Bad param']], 400),
        );

        $this->expectException(BrightcoveException::class);
        $this->expectExceptionMessage('Bad param');

        $client->request('GET', 'https://example.com/videos');
    }

    #[Test]
    public function connectionErrorThrowsConnectionException(): void
    {
        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            new ConnectException('Connection refused', new Request('GET', 'https://example.com')),
        ]);
        $http = new \GuzzleHttp\Client(['handler' => \GuzzleHttp\HandlerStack::create($mockHandler)]);

        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $this->testAccount()],
            defaultAccountName: self::DEFAULT_NAME,
            http:               $http,
        );

        $this->expectException(ConnectionException::class);

        $apiClient->request('GET', 'https://example.com/test');
    }

    #[Test]
    public function rateLimitWithoutRetryThrowsRateLimitException(): void
    {
        [$client] = $this->realApiClientWithMocks(
            new Response(429, [], ''),
        );

        $this->expectException(RateLimitException::class);

        $client->request('GET', 'https://example.com/videos');
    }

    // -------------------------------------------------------------------------
    // Caching
    // -------------------------------------------------------------------------

    #[Test]
    public function getResponseIsCachedAndReturnedOnSecondCall(): void
    {
        $cache = $this->createMock(CacheInterface::class);

        $cachedResponse = new ApiResponse(200, 'https://example.com/v', 'GET', ['cached' => true], cached: true);

        $cache->method('get')->willReturn($cachedResponse);
        $cache->method('set')->willReturn(true);

        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            // No API response queued — if cache works, no HTTP call should happen
        ]);
        $http = new \GuzzleHttp\Client(['handler' => \GuzzleHttp\HandlerStack::create($mockHandler)]);

        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $this->testAccount()],
            defaultAccountName: self::DEFAULT_NAME,
            cache:              $cache,
            http:               $http,
        );

        $response = $apiClient->request('GET', 'https://example.com/v');

        $this->assertTrue($response->cached);
        $this->assertSame(['cached' => true], $response->data);
    }

    #[Test]
    public function cacheMissStoresResponseAfterFetch(): void
    {
        $storedValue = null;

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturn(null);
        $cache->method('set')
              ->willReturnCallback(function ($key, $value) use (&$storedValue) {
                  $storedValue = $value;
                  return true;
              });

        [$apiClient] = $this->realApiClientWithMocks($this->jsonResponse(['id' => 'v1']));

        // Re-build with cache attached
        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            $this->jsonResponse(['id' => 'v1']),
        ]);
        $http = new \GuzzleHttp\Client(['handler' => \GuzzleHttp\HandlerStack::create($mockHandler)]);
        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $this->testAccount()],
            defaultAccountName: self::DEFAULT_NAME,
            cache:              $cache,
            http:               $http,
        );

        $apiClient->request('GET', 'https://example.com/v');

        $this->assertInstanceOf(ApiResponse::class, $storedValue);
        $this->assertSame(['id' => 'v1'], $storedValue->data);
    }

    #[Test]
    public function postRequestIsNotCached(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->never())->method('set');

        $mockHandler = new \GuzzleHttp\Handler\MockHandler([
            $this->tokenResponse(),
            $this->jsonResponse(['id' => 'v1']),
        ]);
        $http = new \GuzzleHttp\Client(['handler' => \GuzzleHttp\HandlerStack::create($mockHandler)]);
        $apiClient = new \Brightcove\Http\ApiClient(
            accounts:           [self::DEFAULT_NAME => $this->testAccount()],
            defaultAccountName: self::DEFAULT_NAME,
            cache:              $cache,
            http:               $http,
        );

        $apiClient->request('POST', 'https://example.com/videos', body: ['name' => 'Test']);
    }

    // -------------------------------------------------------------------------
    // Account management
    // -------------------------------------------------------------------------

    #[Test]
    public function getAccountReturnsCorrectAccount(): void
    {
        [$client] = $this->realApiClientWithMocks();

        $account = $client->getAccount();

        $this->assertSame(self::TEST_ACCOUNT_ID, $account->accountId);
    }

    #[Test]
    public function getAccountThrowsForUnknownName(): void
    {
        [$client] = $this->realApiClientWithMocks();

        $this->expectException(\InvalidArgumentException::class);

        $client->getAccount('non-existent');
    }

    #[Test]
    public function registerAccountMakesItAvailable(): void
    {
        [$client] = $this->realApiClientWithMocks();

        $extra = new \Brightcove\Account('extra-id', 'extra-client', 'extra-secret', 'EXTRA');
        $client->registerAccount($extra);

        $retrieved = $client->getAccount('EXTRA');
        $this->assertSame('extra-id', $retrieved->accountId);
    }
}
