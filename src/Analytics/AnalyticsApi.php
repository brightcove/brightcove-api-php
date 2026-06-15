<?php

declare(strict_types=1);

namespace Brightcove\Analytics;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Analytics API v1.
 *
 * The Analytics API uses a different base URL from the CMS API and does NOT
 * embed the account ID in the path — it is instead passed as the `accounts`
 * query parameter (which this class injects automatically).
 *
 * @see https://apis.support.brightcove.com/analytics/references/reference.html
 */
final class AnalyticsApi
{
    private const BASE_URL = 'https://analytics.api.brightcove.com/v1/data';

    public function __construct(private readonly ApiClientInterface $client) {}

    /**
     * Run an analytics report query.
     *
     * Required parameters (passed in $params):
     *   - dimensions  string  Comma-separated list (e.g. "video,player")
     *   - from        string  Start date/time (e.g. "-30d", ISO 8601)
     *   - to          string  End date/time
     *
     * Optional parameters:
     *   - where       string  Filter expression (e.g. "video==abc123")
     *   - fields      string  Comma-separated list of metric fields
     *   - sort        string  Field to sort by, prefix "-" for descending
     *   - limit       int     Max rows returned (default 10, max 200)
     *   - offset      int     Pagination offset
     *   - format      string  "json" (default) | "csv" | "xlxs"
     *   - reconciled  bool    Whether to use reconciled data
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options  account, cache, timeout
     */
    public function query(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'dimensions' => ['required' => true],
        ]);

        $accountId    = $this->client->getAccount($options['account'] ?? null)->accountId;
        $queryParams  = array_merge(['accounts' => $accountId], $params);

        return $this->client->request(
            method:      'GET',
            url:         self::BASE_URL,
            queryParams: $queryParams,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve available dimensions for the account.
     *
     * @param array<string, mixed> $options
     */
    public function dimensions(array $options = []): ApiResponse
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;

        return $this->client->request(
            method:      'GET',
            url:         'https://analytics.api.brightcove.com/v1/dimensions',
            queryParams: ['accounts' => $accountId],
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }
}
