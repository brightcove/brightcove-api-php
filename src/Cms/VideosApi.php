<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove CMS API /videos resource.
 *
 * Every public method maps 1-to-1 with a CMS API endpoint.  Pagination,
 * token management, caching, and retries are handled transparently by
 * ApiClient — this class only deals with endpoint paths and validation.
 *
 * @see https://apis.support.brightcove.com/cms/references/reference.html#tag/Videos
 */
final class VideosApi
{
    private const BASE = 'https://cms.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Listing / searching
    // -------------------------------------------------------------------------

    /**
     * List videos, optionally filtered/sorted.
     *
     * @param array<string, mixed> $params   q, limit, offset, sort, …
     * @param array<string, mixed> $options  account, cache, timeout
     */
    public function list(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/videos', $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Fetch every video in the account across multiple paginated requests.
     *
     * @param array<string, mixed> $params   Same filters as list()
     * @param array<string, mixed> $options
     */
    public function listAll(array $params = [], array $options = []): ApiResponse
    {
        $countResponse = $this->count($params, $options);
        $total         = (int) ($countResponse->data['count'] ?? 0);
        $limit         = (int) ($params['limit'] ?? 100);
        $pages         = (int) ceil($total / max(1, $limit));

        $allData = [];
        for ($i = 0; $i < $pages; $i++) {
            $pageParams   = array_merge($params, ['limit' => $limit, 'offset' => $i * $limit]);
            $pageResponse = $this->list($pageParams, $options);
            $allData      = array_merge($allData, (array) $pageResponse->data);
        }

        return new ApiResponse($countResponse->statusCode, $countResponse->requestUrl, 'GET', $allData);
    }

    /**
     * Get total video count, matching optional search params.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function count(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/counts/videos', $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Single video CRUD
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $options  Add `withSources: true` or `withAudioTracks: true`
     */
    public function get(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], [
            'video_id' => ['required' => true],
        ]);

        $response = $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );

        if (!empty($options['withSources'])) {
            $sourcesResponse = $this->sources($videoId, $options);
            $response        = $this->withExtra($response, ['sources' => $sourcesResponse->data]);
        }

        if (!empty($options['withAudioTracks'])) {
            $tracksResponse = $this->audioTracks($videoId, $options);
            $response       = $this->withExtra($response, ['audio_tracks' => $tracksResponse->data]);
        }

        return $response;
    }

    /**
     * @param array<string, mixed> $params  name (required), state, tags, custom_fields, geo, schedule
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'name'          => ['required' => true],
            'state'         => ['allowed' => ['ACTIVE', 'INACTIVE']],
            'tags'          => ['type' => 'array'],
            'custom_fields' => ['type' => 'map'],
            'geo'           => ['type' => 'map'],
            'schedule'      => ['type' => 'map'],
        ]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/videos', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $params  state, tags, custom_fields, geo, schedule, text_tracks
     * @param array<string, mixed> $options
     */
    public function update(string $videoId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(array_merge($params, ['video_id' => $videoId]), [
            'video_id'      => ['required' => true],
            'state'         => ['allowed' => ['ACTIVE', 'INACTIVE']],
            'tags'          => ['type' => 'array'],
            'custom_fields' => ['type' => 'map'],
            'geo'           => ['type' => 'map'],
            'schedule'      => ['type' => 'map'],
            'text_tracks'   => ['type' => 'array'],
        ]);

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/videos/{$videoId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function delete(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], [
            'video_id' => ['required' => true],
        ]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/videos/{$videoId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Sub-resources
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $options
     */
    public function sources(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/sources", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function audioTracks(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/audio_tracks", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function images(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/images", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function digitalMaster(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/digital_master", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function archive(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/archive", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Multilingual variants
    // -------------------------------------------------------------------------

    /**
     * List all metadata variants (per-language overrides) for a video.
     *
     * @param array<string, mixed> $options
     */
    public function variants(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/variants", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Get the variant for a single language.
     *
     * @param array<string, mixed> $options
     */
    public function getVariant(string $videoId, string $language, array $options = []): ApiResponse
    {
        Validator::validate(
            ['video_id' => $videoId, 'language' => $language],
            ['video_id' => ['required' => true], 'language' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/variants/{$language}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a new language variant. `$params` must include `language`.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function createVariant(string $videoId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(
            array_merge($params, ['video_id' => $videoId]),
            ['video_id' => ['required' => true], 'language' => ['required' => true]],
        );

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/videos/{$videoId}/variants", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update the variant for a single language.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function updateVariant(string $videoId, string $language, array $params, array $options = []): ApiResponse
    {
        Validator::validate(
            ['video_id' => $videoId, 'language' => $language],
            ['video_id' => ['required' => true], 'language' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/videos/{$videoId}/variants/{$language}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Playlist references
    // -------------------------------------------------------------------------

    /**
     * Get all manual playlists the video belongs to.
     *
     * @param array<string, mixed> $options
     */
    public function getReferences(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/videos/{$videoId}/references", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Remove the video from all manual playlists.
     *
     * @param array<string, mixed> $options
     */
    public function removeReferences(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/videos/{$videoId}/references", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function url(string $path, array $options = []): string
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        return self::BASE . "/{$accountId}" . $path;
    }

    private function withExtra(ApiResponse $base, array $extra): ApiResponse
    {
        return new ApiResponse(
            $base->statusCode,
            $base->requestUrl,
            $base->requestMethod,
            array_merge((array) $base->data, $extra),
            $base->cached,
        );
    }
}
