<?php

declare(strict_types=1);

namespace Brightcove\Tests\Auth;

use Brightcove\Auth\AccessToken;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class AccessTokenTest extends ApiTestCase
{
    #[Test]
    public function freshTokenIsNotExpired(): void
    {
        $token = new AccessToken('abc', 'Bearer', 300);

        $this->assertFalse($token->isExpired());
    }

    #[Test]
    public function tokenExpiresWithinBufferIsConsideredExpired(): void
    {
        // expires_in = 5 seconds, which is less than the 10-second buffer
        $token = new AccessToken('abc', 'Bearer', 5);

        $this->assertTrue($token->isExpired());
    }

    #[Test]
    public function zeroExpiresInIsImmediatelyExpired(): void
    {
        $token = new AccessToken('abc', 'Bearer', 0);

        $this->assertTrue($token->isExpired());
    }

    #[Test]
    public function bearerHeaderContainsToken(): void
    {
        $token = new AccessToken('my-secret-token', 'Bearer', 300);

        $this->assertSame('Bearer my-secret-token', $token->bearerHeader());
    }

    #[Test]
    public function accessTokenValueIsExposed(): void
    {
        $token = new AccessToken('tok123', 'Bearer', 300);

        $this->assertSame('tok123', $token->accessToken);
        $this->assertSame('Bearer', $token->tokenType);
    }

    #[Test]
    public function getRemainingLifetimeReflectsBufferedExpiry(): void
    {
        $token = new AccessToken('abc', 'Bearer', 300);

        // 300s lifetime minus the 10s safety buffer leaves ~290s. Allow a small
        // wall-clock tolerance for slow CI.
        $remaining = $token->getRemainingLifetime();
        $this->assertGreaterThanOrEqual(285, $remaining);
        $this->assertLessThanOrEqual(290, $remaining);
    }

    #[Test]
    public function getRemainingLifetimeIsZeroForExpiredToken(): void
    {
        $token = new AccessToken('abc', 'Bearer', 0);

        $this->assertSame(0, $token->getRemainingLifetime());
    }
}
