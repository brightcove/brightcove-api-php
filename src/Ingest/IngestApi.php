<?php

declare(strict_types=1);

namespace Brightcove\Ingest;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Dynamic Ingest API v1.
 *
 * The Ingest API uses a distinct base URL from the CMS API and embeds both
 * the account ID and the target video ID in the path.
 *
 * Typical flow:
 *   1. Create an empty video shell with CmsApi::videos->create()
 *   2. Call IngestApi::ingest() with the returned video ID
 *
 * @see https://apis.support.brightcove.com/dynamic-ingest/references/reference.html
 */
final class IngestApi
{
    private const BASE = 'https://ingest.api.brightcove.com/v1/accounts';
    private const PROFILES_BASE = 'https://ingestion.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    /**
     * List the available ingest profiles for the account.
     *
     * Note this hits a different sub-domain (ingestion.api.brightcove.com) than
     * the rest of the Ingest API. Returns a JSON array; ApiResponse::data is
     * therefore array-of-objects, not the usual {item_count, items} wrapper.
     *
     * @param array<string, mixed> $options
     */
    public function listProfiles(array $options = []): ApiResponse
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        $url       = self::PROFILES_BASE . "/{$accountId}/profiles";

        return $this->client->request(
            method:      'GET',
            url:         $url,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Submit an ingest request for an existing video.
     *
     * Required parameters:
     *   - master   array   Source definition — must include at least `url`
     *
     * Optional parameters:
     *   - profile          string  Ingest profile name (e.g. "multi-platform-standard-static").
     *                               When omitted, Brightcove uses the account's default profile.
     *   - text_tracks      array   VTT caption/chapter tracks
     *   - audio_tracks     array   Additional audio tracks
     *   - poster           array   Poster image source
     *   - thumbnail        array   Thumbnail image source
     *   - capture-images   bool    Whether to capture images from video
     *   - callbacks        array   Notification URLs
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function ingest(string $videoId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(array_merge($params, ['video_id' => $videoId]), [
            'video_id' => ['required' => true],
            'master'   => ['required' => true, 'type' => 'map'],
        ]);

        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        $url       = self::BASE . "/{$accountId}/videos/{$videoId}/ingest-requests";

        return $this->client->request(
            method:      'POST',
            url:         $url,
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Submit an ingest request that adds assets to an existing video WITHOUT a
     * new master/transcode — e.g. a poster, thumbnail, captured images, or text
     * tracks. Unlike {@see ingest()}, `profile` and `master` are not required.
     *
     * Examples:
     *   $ingest->addAssets($id, ['poster'    => ['url' => '…', 'height' => 720]]);
     *   $ingest->addAssets($id, ['thumbnail' => ['url' => '…']]);
     *   $ingest->addAssets($id, ['text_tracks' => [['url' => '…', 'srclang' => 'en', 'kind' => 'captions']]]);
     *
     * @param array<string, mixed> $params  Any ingest-request body (poster,
     *                                       thumbnail, images, text_tracks, callbacks, …)
     * @param array<string, mixed> $options
     */
    public function addAssets(string $videoId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        $url       = self::BASE . "/{$accountId}/videos/{$videoId}/ingest-requests";

        return $this->client->request(
            method:      'POST',
            url:         $url,
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve the status of a specific ingest job.
     *
     * @param array<string, mixed> $options
     */
    public function getJob(string $videoId, string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['video_id' => $videoId, 'job_id' => $jobId],
            ['video_id' => ['required' => true], 'job_id' => ['required' => true]],
        );

        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        $url       = self::BASE . "/{$accountId}/videos/{$videoId}/ingest-requests/{$jobId}";

        return $this->client->request(
            method:      'GET',
            url:         $url,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve all ingest jobs for a video.
     *
     * @param array<string, mixed> $options
     */
    public function listJobs(string $videoId, array $options = []): ApiResponse
    {
        Validator::validate(['video_id' => $videoId], ['video_id' => ['required' => true]]);

        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        $url       = self::BASE . "/{$accountId}/videos/{$videoId}/ingest-requests";

        return $this->client->request(
            method:      'GET',
            url:         $url,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }
}
