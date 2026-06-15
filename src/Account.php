<?php

declare(strict_types=1);

namespace Brightcove;

/**
 * Immutable value object holding credentials for a single Brightcove account.
 */
final class Account
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $clientId,
        public readonly string $clientSecret,
        public readonly string $name,
    ) {}
}
