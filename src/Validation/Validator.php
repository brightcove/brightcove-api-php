<?php

declare(strict_types=1);

namespace Brightcove\Validation;

use Brightcove\Exceptions\ValidationException;

/**
 * Lightweight parameter validator used by every API class before a request is dispatched.
 *
 * Each rule in $rules is keyed by the parameter name and may contain:
 *   - required (bool)  — throws if the key is absent or empty
 *   - type    (string) — 'array', 'map' (assoc array), 'string', 'int', 'float', 'bool'
 *   - allowed (array)  — enumeration of valid scalar values
 */
final class Validator
{
    /**
     * @param array<string, mixed>                                            $params
     * @param array<string, array{required?: bool, type?: string, allowed?: list<mixed>}> $rules
     *
     * @throws ValidationException
     */
    public static function validate(array $params, array $rules): void
    {
        $missing = [];
        foreach ($rules as $field => $rule) {
            if (!empty($rule['required']) && self::isEmpty($params[$field] ?? null)) {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            throw new ValidationException(
                'Missing required parameters: ' . implode(', ', $missing),
            );
        }

        $fieldErrors = [];
        foreach ($params as $field => $value) {
            if (!isset($rules[$field])) {
                continue;
            }

            $rule = $rules[$field];
            $errs = [];

            if (isset($rule['type'])) {
                $typeOk = match ($rule['type']) {
                    'array' => is_array($value) && array_is_list($value),
                    'map'   => is_array($value) && !array_is_list($value),
                    'string' => is_string($value),
                    'int'    => is_int($value),
                    'float'  => is_float($value) || is_int($value),
                    'bool'   => is_bool($value),
                    default  => true,
                };

                if (!$typeOk) {
                    $errs[] = "\"{$field}\" must be of type {$rule['type']}";
                }
            }

            if (isset($rule['allowed']) && !in_array($value, $rule['allowed'], strict: true)) {
                $allowed = implode(', ', $rule['allowed']);
                $errs[]  = "\"{$field}\" has invalid value \"{$value}\"; allowed: {$allowed}";
            }

            if ($errs !== []) {
                $fieldErrors[$field] = $errs;
            }
        }

        if ($fieldErrors !== []) {
            $flat = implode('; ', array_merge(...array_values($fieldErrors)));
            throw new ValidationException('Validation failed: ' . $flat, $fieldErrors);
        }
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }
}
