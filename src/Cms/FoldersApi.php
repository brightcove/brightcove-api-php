<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove CMS API /folders resource and the nested
 * /folders/{id}/videos sub-resource.
 *
 * @see https://apis.support.brightcove.com/cms/references/reference.html#tag/Folders
 */
final class FoldersApi
{
    private const BASE = 'https://cms.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Folder CRUD
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $options
     */
    public function list(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/folders', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function get(string $folderId, array $options = []): ApiResponse
    {
        Validator::validate(['folder_id' => $folderId], ['folder_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/folders/{$folderId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $params  name (required)
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'name' => ['required' => true],
        ]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/folders', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function update(string $folderId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(['folder_id' => $folderId], ['folder_id' => ['required' => true]]);

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/folders/{$folderId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function delete(string $folderId, array $options = []): ApiResponse
    {
        Validator::validate(['folder_id' => $folderId], ['folder_id' => ['required' => true]]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/folders/{$folderId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Videos within a folder
    // -------------------------------------------------------------------------

    /**
     * List videos assigned to the given folder.
     *
     * The second argument is a query-params array, NOT the request-options
     * array used by the rest of the library. Pass `account`, `cache` and
     * `timeout` in the third argument:
     *
     *     $folders->listVideos('f1', ['limit' => 20, 'sort' => '-created_at']);
     *     $folders->listVideos('f1', ['limit' => 20], ['account' => 'partner']);
     *
     * Passing request options second (the pre-1.0 signature) sends them to the
     * CMS API as query parameters, so account switching, caching and timeouts
     * are silently ignored.
     *
     * @param array<string, mixed> $params  Query params (limit, offset, q, sort, …)
     * @param array<string, mixed> $options Request options: account, cache, timeout
     */
    public function listVideos(string $folderId, array $params = [], array $options = []): ApiResponse
    {
        Validator::validate(['folder_id' => $folderId], ['folder_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/folders/{$folderId}/videos", $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Assign a video to the folder.
     *
     * @param array<string, mixed> $options
     */
    public function addVideo(string $folderId, string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['folder_id' => $folderId, 'video_id' => $videoId],
            ['folder_id' => ['required' => true], 'video_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PUT',
            url:         $this->url("/folders/{$folderId}/videos/{$videoId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Remove a video from the folder.
     *
     * @param array<string, mixed> $options
     */
    public function removeVideo(string $folderId, string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['folder_id' => $folderId, 'video_id' => $videoId],
            ['folder_id' => ['required' => true], 'video_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/folders/{$folderId}/videos/{$videoId}", $options),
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
}
