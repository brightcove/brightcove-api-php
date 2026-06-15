<?php

declare(strict_types=1);

namespace Brightcove\Exceptions;

final class ValidationException extends BrightcoveException
{
    /** @var array<string, string[]> */
    private readonly array $errors;

    /**
     * @param array<string, string[]> $errors  Field-keyed map of error messages
     */
    public function __construct(string $message, array $errors = [])
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    /**
     * @return array<string, string[]>
     */
    public function getValidationErrors(): array
    {
        return $this->errors;
    }
}
