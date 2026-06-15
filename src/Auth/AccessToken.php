<?php

declare(strict_types=1);

namespace Brightcove\Auth;

use DateTimeImmutable;

/**
 * Immutable representation of a Brightcove OAuth access token.
 *
 * Tokens are considered expired EXPIRY_BUFFER_SECONDS before their real
 * expiry so a stale token is never forwarded on a request.
 */
final class AccessToken
{
    private const EXPIRY_BUFFER_SECONDS = 10;

    private readonly DateTimeImmutable $expiresAt;

    public function __construct(
        public readonly string $accessToken,
        public readonly string $tokenType,
        int $expiresIn,
    ) {
        $this->expiresAt = new DateTimeImmutable(
            '+' . max(0, $expiresIn - self::EXPIRY_BUFFER_SECONDS) . ' seconds'
        );
    }

    public function isExpired(): bool
    {
        return $this->expiresAt <= new DateTimeImmutable();
    }

    /**
     * Seconds remaining until the token is treated as expired (0 if already expired).
     *
     * Used to set a matching TTL when persisting tokens to a PSR-16 cache so the
     * cache entry expires no later than the token itself.
     */
    public function getRemainingLifetime(): int
    {
        $diff = $this->expiresAt->getTimestamp() - (new DateTimeImmutable())->getTimestamp();
        return max(0, $diff);
    }

    public function bearerHeader(): string
    {
        return 'Bearer ' . $this->accessToken;
    }
}
