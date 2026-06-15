<?php

declare(strict_types=1);

namespace Brightcove\Tests;

use Brightcove\Account;
use Brightcove\Http\ApiClient;
use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

/**
 * Base test case providing helpers shared across all API class tests.
 */
abstract class ApiTestCase extends TestCase
{
    protected const TEST_ACCOUNT_ID = 'test-account-123';
    protected const TEST_CLIENT_ID  = 'test-client-id';
    protected const TEST_SECRET     = 'test-client-secret';
    protected const DEFAULT_NAME    = 'DEFAULT';

    // -------------------------------------------------------------------------
    // Mock ApiClient (for API class unit tests)
    // -------------------------------------------------------------------------

    /**
     * Returns a mock ApiClient whose getAccount() returns a test Account and
     * whose request() records every call in $callLog.
     *
     * Usage:
     *   [$mock, $log] = $this->mockApiClient(['id' => 'v1']);
     *   $api->someMethod('arg');
     *   $this->assertSame('GET', $log[0]['method']);
     *
     * @return array{0: ApiClient, 1: array<int, array<string, mixed>>}
     */
    protected function mockApiClient(mixed $data = null, int $statusCode = 200): array
    {
        $account  = $this->testAccount();
        $mock     = $this->createMock(ApiClientInterface::class);
        $callLog  = new \ArrayObject();

        $mock->method('getAccount')->willReturn($account);

        $mock->method('request')
             ->willReturnCallback(
                 function (
                     string $method,
                     string $url,
                     array $queryParams = [],
                     mixed $body = null,
                     ?string $accountName = null,
                     bool $useCache = true,
                     ?int $timeout = null,
                     array $authHeaders = [],
                 ) use ($callLog, $statusCode, $data): ApiResponse {
                     $callLog[] = [
                         'method'      => $method,
                         'url'         => $url,
                         'queryParams' => $queryParams,
                         'body'        => $body,
                         'accountName' => $accountName,
                         'useCache'    => $useCache,
                         'authHeaders' => $authHeaders,
                     ];
                     return new ApiResponse($statusCode, $url, $method, $data);
                 }
             );

        return [$mock, $callLog];
    }

    // -------------------------------------------------------------------------
    // Real ApiClient backed by Guzzle MockHandler (for ApiClient + Auth tests)
    // -------------------------------------------------------------------------

    /**
     * Builds a real ApiClient wired to a Guzzle MockHandler.
     *
     * The first response in $apiResponses is preceded automatically by a
     * successful OAuth token response so callers only list the API responses.
     *
     * @return array{0: ApiClient, 1: MockHandler}
     */
    protected function realApiClientWithMocks(Response ...$apiResponses): array
    {
        $tokenResponse = $this->tokenResponse();

        $mockHandler  = new MockHandler([$tokenResponse, ...$apiResponses]);
        $handlerStack = HandlerStack::create($mockHandler);
        $http         = new GuzzleClient(['handler' => $handlerStack]);

        $account = $this->testAccount();

        $apiClient = new ApiClient(
            accounts:           [self::DEFAULT_NAME => $account],
            defaultAccountName: self::DEFAULT_NAME,
            http:               $http,
        );

        return [$apiClient, $mockHandler];
    }

    // -------------------------------------------------------------------------
    // Fixtures
    // -------------------------------------------------------------------------

    protected function testAccount(): Account
    {
        return new Account(
            self::TEST_ACCOUNT_ID,
            self::TEST_CLIENT_ID,
            self::TEST_SECRET,
            self::DEFAULT_NAME,
        );
    }

    protected function tokenResponse(): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'access_token' => 'test-access-token',
            'token_type'   => 'Bearer',
            'expires_in'   => 300,
        ]));
    }

    protected function jsonResponse(mixed $data, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($data));
    }

    protected function emptyResponse(int $status = 204): Response
    {
        return new Response($status);
    }
}
