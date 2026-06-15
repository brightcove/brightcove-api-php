<?php

declare(strict_types=1);

namespace Brightcove\Playback;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Playback API v1.
 *
 * Authentication options (in priority order):
 *   1. Policy Key  — pass `playbackPolicyKey` to BrightcoveClient constructor.
 *                    Sent as `BCOV-Policy {key}` header.
 *   2. OAuth Bearer token — falls back to the shared OAuthClient when no
 *                    policy key is configured.
 *
 * The Playback API is read-only; it supports retrieving individual videos and
 * playlists by their Video Cloud ID or reference ID, and searching within an
 * account (requires a search-enabled policy key).
 *
 * @see https://apis.support.brightcove.com/playback/references/reference.html
 */
final class PlaybackApi
{
    private const BASE = 'https://playback.api.brightcove.com/playback/v1/accounts';

    public function __construct(
        private readonly ApiClientInterface $client,
        private readonly ?string $policyKey = null,
    ) {}

    // -------------------------------------------------------------------------
    // Videos
    // -------------------------------------------------------------------------

    /**
     * Retrieve a single video by its Video Cloud ID.
     *
     * @param array<string, mixed> $options
     */
    public function getVideo(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        return $this->client->request(
            method:           'GET',
            url:              $this->url("/videos/{$videoId}", $options),
            accountName:      $options['account'] ?? null,
            useCache:         $options['cache'] ?? true,
            timeout:          $options['timeout'] ?? null,
            authHeaders:     $this->authHeader(),
        );
    }

    /**
     * Retrieve a single video by its reference ID.
     *
     * @param array<string, mixed> $options
     */
    public function getVideoByReferenceId(string $referenceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['reference_id' => $referenceId],
            ['reference_id' => ['required' => true]],
        );

        return $this->client->request(
            method:           'GET',
            url:              $this->url("/videos/ref:{$referenceId}", $options),
            accountName:      $options['account'] ?? null,
            useCache:         $options['cache'] ?? true,
            timeout:          $options['timeout'] ?? null,
            authHeaders:     $this->authHeader(),
        );
    }

    /**
     * Search for videos using a search-enabled policy key.
     *
     * Common params:
     *   - q       string  Lucene-style search query
     *   - limit   int     Max results (default 20, max 100)
     *   - offset  int     Pagination offset
     *   - sort    string  Field name, prefix "-" for descending
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function searchVideos(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:           'GET',
            url:              $this->url('/videos', $options),
            queryParams:      $params,
            accountName:      $options['account'] ?? null,
            useCache:         $options['cache'] ?? true,
            timeout:          $options['timeout'] ?? null,
            authHeaders:     $this->authHeader(),
        );
    }

    // -------------------------------------------------------------------------
    // Playlists
    // -------------------------------------------------------------------------

    /**
     * Retrieve a playlist by its Video Cloud ID.
     *
     * @param array<string, mixed> $options
     */
    public function getPlaylist(string $playlistId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['playlist_id' => $playlistId],
            ['playlist_id' => ['required' => true]],
        );

        return $this->client->request(
            method:           'GET',
            url:              $this->url("/playlists/{$playlistId}", $options),
            accountName:      $options['account'] ?? null,
            useCache:         $options['cache'] ?? true,
            timeout:          $options['timeout'] ?? null,
            authHeaders:     $this->authHeader(),
        );
    }

    /**
     * Retrieve a playlist by its reference ID.
     *
     * @param array<string, mixed> $options
     */
    public function getPlaylistByReferenceId(string $referenceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['reference_id' => $referenceId],
            ['reference_id' => ['required' => true]],
        );

        return $this->client->request(
            method:           'GET',
            url:              $this->url("/playlists/ref:{$referenceId}", $options),
            accountName:      $options['account'] ?? null,
            useCache:         $options['cache'] ?? true,
            timeout:          $options['timeout'] ?? null,
            authHeaders:     $this->authHeader(),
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

    /**
     * Returns a headers map setting Authorization to BCOV-Policy when a policy
     * key is configured, or an empty array to fall back to OAuth Bearer.
     *
     * @return array<string, string>
     */
    private function authHeader(): array
    {
        return $this->policyKey !== null
            ? ['Authorization' => 'BCOV-Policy ' . $this->policyKey]
            : [];
    }
}
