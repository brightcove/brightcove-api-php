<?php

declare(strict_types=1);

namespace Brightcove\Http;

/**
 * Immutable value object returned by every API call.
 */
final class ApiResponse
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string $requestUrl,
        public readonly string $requestMethod,
        public readonly mixed $data,
        public readonly bool $cached = false,
    ) {}
}
