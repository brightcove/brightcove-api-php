<?php

declare(strict_types=1);

namespace Brightcove\Sites;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Gallery Sites API.
 *
 * The Sites API is the store behind Gallery portals and the modern builder
 * embeds (the `*_ipx` templates). It is a different product from the classic
 * In-Page Experience API wrapped by {@see \Brightcove\Experiences\ExperiencesApi}:
 * the two issue different records and different 24-hex ids, and they must not
 * be used interchangeably.
 *
 * Builder embeds are Gallery sites, so the public URL to put in an iframe is
 * returned by {@see self::urls()}. The list is ordered with the default
 * `*.ipx.*` URL first and then any custom-domain routes.
 *
 * Authentication is standard OAuth Bearer (the same credentials as CMS) and
 * the client credentials need the `video-cloud/experience/read` scope (or
 * `video-cloud/experience/all` for writes).
 *
 * @see https://gallery.support.brightcove.com/develop/reference.html
 */
final class SitesApi
{
    private const BASE = 'https://gallery.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Sites
    // -------------------------------------------------------------------------

    /**
     * List all Gallery sites for the account.
     *
     * Common params: q, limit, offset, sort.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function list(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/sites', $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a single Gallery site by ID.
     *
     * @param array<string, mixed> $options
     */
    public function get(string $siteId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/sites/{$siteId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a Gallery site or builder embed.
     *
     * Required:
     *   - name      string  Display name
     *   - template  string  Gallery template ID (builder embeds end in `_ipx`)
     *   - theme     string  Theme/skin ID for the chosen template
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'name'     => ['required' => true],
            'template' => ['required' => true],
            'theme'    => ['required' => true],
        ]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/sites', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update an existing Gallery site.
     *
     * The API performs a top-level merge: send only the fields being changed.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function update(string $siteId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PUT',
            url:         $this->url("/sites/{$siteId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Delete a Gallery site.
     *
     * @param array<string, mixed> $options
     */
    public function delete(string $siteId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/sites/{$siteId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Duplicate a Gallery site into a new site.
     *
     * @param array<string, mixed> $params   Optional `overwriteFields` map.
     * @param array<string, mixed> $options
     */
    public function duplicate(string $siteId, array $params = [], array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/sites/{$siteId}/actions/duplicate", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Publish the stored draft of a Gallery site.
     *
     * @param array<string, mixed> $options
     */
    public function publish(string $siteId, array $options = []): ApiResponse
    {
        return $this->setPublishState($siteId, 'publish', $options);
    }

    /**
     * Take a Gallery site offline without deleting its draft.
     *
     * @param array<string, mixed> $options
     */
    public function unpublish(string $siteId, array $options = []): ApiResponse
    {
        return $this->setPublishState($siteId, 'unpublish', $options);
    }

    /**
     * Get the public URL(s) configured for a Gallery site.
     *
     * The response is a list of URL strings. The default `*.ipx.*` (builder
     * embed) or `*.gallerysites.net` (portal) URL is first, followed by any
     * custom-domain routes. Use the first entry as the iframe `src`.
     *
     * @param array<string, mixed> $options
     */
    public function urls(string $siteId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        $query = [];
        if (array_key_exists('onlyActive', $options)) {
            $query['onlyActive'] = $options['onlyActive'] ? 'true' : 'false';
        }

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/sites/{$siteId}/urls", $options),
            queryParams: $query,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Search the account's videos in the context of one Gallery site.
     *
     * @param array<string, mixed> $params  page, count, q, category, sort.
     * @param array<string, mixed> $options
     */
    public function videos(string $siteId, array $params = [], array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/sites/{$siteId}/videos", $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Get the videos the server resolves site-wide for a Gallery site.
     *
     * @param array<string, mixed> $options
     */
    public function siteVideos(string $siteId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/sites/{$siteId}/sitevideos", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $options
     */
    private function setPublishState(string $siteId, string $flag, array $options): ApiResponse
    {
        Validator::validate(
            ['site_id' => $siteId],
            ['site_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PUT',
            url:         $this->url("/sites/{$siteId}", $options),
            queryParams: [$flag => 'true'],
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    private function url(string $path, array $options = []): string
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        return self::BASE . "/{$accountId}" . $path;
    }
}
