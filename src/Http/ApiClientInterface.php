<?php

declare(strict_types=1);

namespace Brightcove\Http;

use Brightcove\Account;
use Brightcove\Auth\AccessToken;

/**
 * Contract for the low-level HTTP client used by every API class.
 *
 * Introducing this interface lets tests supply a mock without needing to
 * un-seal ApiClient.
 */
interface ApiClientInterface
{
    public function registerAccount(Account $account): void;

    public function getAccount(?string $name = null): Account;

    public function getAccessToken(?string $accountName = null): AccessToken;

    /**
     * @param array<string, mixed>  $queryParams
     * @param array<string, string> $authHeaders
     *   When empty (default), an OAuth Bearer Authorization header is injected.
     *   When non-empty, these headers REPLACE the default OAuth header — useful
     *   for APIs that authenticate differently (e.g. Playback uses BCOV-Policy,
     *   Live uses X-API-KEY).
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
    ): ApiResponse;
}
