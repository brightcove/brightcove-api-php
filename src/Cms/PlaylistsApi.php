<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove CMS API /playlists resource.
 *
 * @see https://apis.support.brightcove.com/cms/references/reference.html#tag/Playlists
 */
final class PlaylistsApi
{
    private const BASE = 'https://cms.api.brightcove.com/v1/accounts';

    private const PLAYLIST_TYPES = [
        'EXPLICIT',
        'ACTIVATED_OLDEST_TO_NEWEST',
        'ACTIVATED_NEWEST_TO_OLDEST',
        'ALPHABETICAL',
        'PLAYS_TOTAL',
        'PLAYS_TRAILING_WEEK',
        'START_DATE_OLDEST_TO_NEWEST',
        'START_DATE_NEWEST_TO_OLDEST',
    ];

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Listing / counting
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $params   q, limit, offset, sort, …
     * @param array<string, mixed> $options
     */
    public function list(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/playlists', $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Fetch every playlist across multiple paginated requests.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function listAll(array $params = [], array $options = []): ApiResponse
    {
        $countResponse = $this->count($options);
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
     * @param array<string, mixed> $options
     */
    public function count(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/counts/playlists', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Single playlist CRUD
    // -------------------------------------------------------------------------

    /**
     * Retrieve one or more playlists by ID.
     *
     * @param string|string[] $playlistIds
     * @param array<string, mixed> $options
     */
    public function get(string|array $playlistIds, array $options = []): ApiResponse
    {
        Validator::validate(['playlist_ids' => $playlistIds], [
            'playlist_ids' => ['required' => true],
        ]);

        $ids = is_array($playlistIds) ? implode(',', $playlistIds) : $playlistIds;

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/playlists/{$ids}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $params  name (required), type (required), …
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'name' => ['required' => true],
            'type' => ['required' => true, 'allowed' => self::PLAYLIST_TYPES],
        ]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/playlists', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $params  favorite, video_ids, …
     * @param array<string, mixed> $options
     */
    public function update(string $playlistId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(array_merge($params, ['playlist_id' => $playlistId]), [
            'playlist_id' => ['required' => true],
            'favorite'    => ['type' => 'bool'],
            'video_ids'   => ['type' => 'array'],
        ]);

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/playlists/{$playlistId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function delete(string $playlistId, array $options = []): ApiResponse
    {
        Validator::validate(['playlist_id' => $playlistId], [
            'playlist_id' => ['required' => true],
        ]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/playlists/{$playlistId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Videos within a playlist
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $options
     */
    public function videos(string $playlistId, array $options = []): ApiResponse
    {
        Validator::validate(['playlist_id' => $playlistId], [
            'playlist_id' => ['required' => true],
        ]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/playlists/{$playlistId}/videos", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function videoCount(string $playlistId, array $options = []): ApiResponse
    {
        Validator::validate(['playlist_id' => $playlistId], [
            'playlist_id' => ['required' => true],
        ]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/counts/playlists/{$playlistId}/videos", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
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
}
