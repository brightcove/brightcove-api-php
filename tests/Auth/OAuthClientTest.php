<?php

declare(strict_types=1);

namespace Brightcove\Tests\Auth;

use Brightcove\Auth\AccessToken;
use Brightcove\Auth\OAuthClient;
use Brightcove\Exceptions\AuthenticationException;
use Brightcove\Tests\ApiTestCase;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;

final class OAuthClientTest extends ApiTestCase
{
    private function makeClient(Response ...$responses): array
    {
        $mockHandler  = new MockHandler($responses);
        $http         = new GuzzleClient(['handler' => HandlerStack::create($mockHandler)]);
        $oauthClient  = new OAuthClient($this->testAccount(), $http);

        return [$oauthClient, $mockHandler];
    }

    // -------------------------------------------------------------------------

    #[Test]
    public function getTokenFetchesNewTokenOnFirstCall(): void
    {
        [$client] = $this->makeClient($this->tokenResponse());

        $token = $client->getToken();

        $this->assertInstanceOf(AccessToken::class, $token);
        $this->assertSame('test-access-token', $token->accessToken);
        $this->assertSame('Bearer', $token->tokenType);
    }

    #[Test]
    public function getTokenReturnsCachedTokenOnSubsequentCalls(): void
    {
        [$client, $handler] = $this->makeClient($this->tokenResponse());

        $first  = $client->getToken();
        $second = $client->getToken();

        $this->assertSame($first, $second, 'Same token instance should be returned');
        $this->assertSame(0, $handler->count(), 'Only one HTTP request should have been made');
    }

    #[Test]
    public function getTokenRefreshesExpiredToken(): void
    {
        // First token expires immediately (0 seconds < 10-second buffer)
        $expiredTokenBody = json_encode([
            'access_token' => 'expired-token',
            'token_type'   => 'Bearer',
            'expires_in'   => 0,
        ]);

        [$client] = $this->makeClient(
            new Response(200, [], $expiredTokenBody),
            $this->tokenResponse(),
        );

        $client->getToken(); // fetches expired token
        $second = $client->getToken(); // should fetch fresh token

        $this->assertSame('test-access-token', $second->accessToken);
    }

    #[Test]
    public function authErrorThrowsAuthenticationException(): void
    {
        $errorBody = json_encode([
            'error'             => 'invalid_client',
            'error_description' => 'Bad credentials',
        ]);

        [$client] = $this->makeClient(new Response(401, [], $errorBody));

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Bad credentials');

        $client->getToken();
    }

    #[Test]
    public function nonJsonResponseThrowsAuthenticationException(): void
    {
        [$client] = $this->makeClient(new Response(200, [], 'not-json'));

        $this->expectException(AuthenticationException::class);

        $client->getToken();
    }

    #[Test]
    public function networkFailureThrowsAuthenticationException(): void
    {
        $mockHandler = new MockHandler([
            new \GuzzleHttp\Exception\ConnectException(
                'Connection refused',
                new \GuzzleHttp\Psr7\Request('POST', 'http://example.com'),
            ),
        ]);
        $http   = new GuzzleClient(['handler' => HandlerStack::create($mockHandler)]);
        $client = new OAuthClient($this->testAccount(), $http);

        $this->expectException(AuthenticationException::class);

        $client->getToken();
    }

    #[Test]
    public function tokenSendsCorrectBasicAuthHeader(): void
    {
        $container  = [];
        $history    = \GuzzleHttp\Middleware::history($container);
        $mockHandler = new MockHandler([$this->tokenResponse()]);
        $stack      = HandlerStack::create($mockHandler);
        $stack->push($history);
        $http   = new GuzzleClient(['handler' => $stack]);
        $client = new OAuthClient($this->testAccount(), $http);

        $client->getToken();

        $request = $container[0]['request'];
        $auth    = $request->getHeaderLine('Authorization');
        $expected = 'Basic ' . base64_encode(self::TEST_CLIENT_ID . ':' . self::TEST_SECRET);

        $this->assertSame($expected, $auth);
    }

    #[Test]
    public function tokenRequestSendsClientCredentialsGrantType(): void
    {
        $container   = [];
        $history     = \GuzzleHttp\Middleware::history($container);
        $mockHandler = new MockHandler([$this->tokenResponse()]);
        $stack       = HandlerStack::create($mockHandler);
        $stack->push($history);
        $http   = new GuzzleClient(['handler' => $stack]);
        $client = new OAuthClient($this->testAccount(), $http);

        $client->getToken();

        $body = (string) $container[0]['request']->getBody();
        $this->assertStringContainsString('grant_type=client_credentials', $body);
    }
}
