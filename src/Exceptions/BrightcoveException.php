<?php

declare(strict_types=1);

namespace Brightcove\Exceptions;

/**
 * Base exception for all errors originating from this library.
 *
 * API error codes (snake_case or UPPER_CASE) are normalised to PascalCase so
 * callers can catch by message prefix rather than relying on raw API strings.
 */
class BrightcoveException extends \RuntimeException
{
    public static function fromApiError(string $errorCode, string $message): self
    {
        $label = self::toPascalCase($errorCode);
        $formatted = "[{$label}] {$message}";

        return match ($label) {
            'ResourceNotFound', 'NotFound' => new ResourceNotFoundException($formatted),
            default => new self($formatted),
        };
    }

    private static function toPascalCase(string $value): string
    {
        return implode('', array_map(
            static fn(string $part) => ucfirst(strtolower($part)),
            preg_split('/[_\s]+/', $value) ?: [$value],
        ));
    }
}
