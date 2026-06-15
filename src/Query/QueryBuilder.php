<?php

declare(strict_types=1);

namespace Brightcove\Query;

/**
 * Translates a structured query array into a Brightcove CMS search string.
 *
 * A query is a flat list of terms interleaved with optional boolean keywords:
 *
 *   QueryBuilder::parse([
 *       'NOT', ['tags' => 'bar'],
 *             ['name' => 'gossip'],
 *       'AND', ['updated_at' => [new \DateTime('2010-08-01'), new \DateTime('2010-10-08')]],
 *   ]);
 *   // → "-tags:bar +name:gossip +updated_at:2010-08-01T…..2010-10-08T…"
 *
 * Boolean keywords (case-sensitive):
 *   'AND' — prepends "+" to the following/adjacent term
 *   'NOT' — prepends "-" to the preceding term
 *
 * Date fields accept a two-element array of DateTime objects or ISO strings.
 * Supported date fields: updated_at, created_at, schedule.starts_at,
 *                         schedule.ends_at, published_at
 */
final class QueryBuilder
{
    private const DATE_FIELDS = [
        'updated_at',
        'created_at',
        'schedule.starts_at',
        'schedule.ends_at',
        'published_at',
    ];

    private const BOOL_PREFIXES = [
        'AND' => '+',
        'NOT' => '-',
    ];

    /**
     * @param list<string|array<string, mixed>> $terms
     */
    public static function parse(array $terms): string
    {
        $booleans = ['AND', 'NOT'];
        $parts    = [];

        for ($i = 0, $len = count($terms); $i < $len; $i++) {
            $term = $terms[$i];

            if (is_string($term) && in_array($term, $booleans, strict: true)) {
                continue;
            }

            $bool = null;

            if ($i > 0 && $terms[$i - 1] === 'NOT') {
                $bool = 'NOT';
            } elseif (
                ($i + 1 < $len && $terms[$i + 1] === 'AND') ||
                ($i > 0 && $terms[$i - 1] === 'AND')
            ) {
                $bool = 'AND';
            }

            $parts[] = self::formatTerm($term, $bool);
        }

        return implode(' ', $parts);
    }

    private static function formatTerm(mixed $term, ?string $bool): string
    {
        $prefix = $bool !== null ? (self::BOOL_PREFIXES[$bool] ?? '') : '';

        if (is_string($term)) {
            return $prefix . $term;
        }

        $parts = [];
        foreach ((array) $term as $field => $value) {
            $formatted = in_array($field, self::DATE_FIELDS, strict: true)
                ? self::formatDateRange((array) $value)
                : (string) $value;

            $parts[] = $prefix . $field . ':' . $formatted;
        }

        return implode(' ', $parts);
    }

    /**
     * @param list<string|\DateTimeInterface> $range
     */
    private static function formatDateRange(array $range): string
    {
        $dates = array_map(
            static fn($d) => $d instanceof \DateTimeInterface
                ? $d->format(\DateTimeInterface::ATOM)
                : (string) $d,
            $range,
        );

        return implode('..', $dates);
    }
}
