<?php

declare(strict_types=1);

namespace Brightcove\Live;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Live 2.0 API.
 *
 * Authentication: standard OAuth Bearer (same credentials as the CMS API).
 * The required OAuth operation scopes are:
 *
 *   - video-cloud/livev2/jobs/read
 *   - video-cloud/livev2/jobs/create
 *   - video-cloud/livev2/jobs/update
 *   - video-cloud/livev2/jobs/delete
 *   - video-cloud/livev2/jobs/all
 *   - video-cloud/livev2/metrics/read
 *
 * Account model: the standard Video Cloud account ID is embedded in the
 * path (unlike the legacy Live 1.0 API which used api.bcovlive.io with a
 * tenant-level X-API-KEY).
 *
 * Endpoint groups:
 *   - Jobs:         create / get / update / start / stop / delete / list
 *   - Playback:     issue playback token, resolve playback URL
 *   - Notifications: list account-wide or per-job
 *   - Metrics:      live job metrics + supported metrics list
 *
 * @see https://apis.support.brightcove.com/live-2-0/references/reference.html
 * @see https://apis.support.brightcove.com/live-2-0/getting-started/overview-brightcove-live-2-0-api.html
 */
final class LiveApi
{
    private const BASE = 'https://api.live.brightcove.com/v2';

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Jobs
    // -------------------------------------------------------------------------

    /**
     * Create a live streaming job.
     *
     * Common request fields:
     *   - name               string  Display name
     *   - description        string  Short description
     *   - input              array   Required.  Includes `protocol` (rtmp/srt/rtp), CIDR allow-list, etc.
     *   - outputs            array   Required.  `video` and `audio` rendition lists.
     *   - manifest           array   Manifest config (HLS/DASH window sizes, segment format, …)
     *   - region             string  Required.  AWS region (e.g. "us-east-1").
     *   - type               string  "event" | "linear" | other supported types
     *   - live_to_vod        bool
     *   - playback_rights_id string
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function createJob(array $params, array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'POST',
            url:         $this->url('/jobs', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * List live jobs for the account.
     *
     * @param array<string, mixed> $params   pagination / filter (e.g. page_size, page_offset, search)
     * @param array<string, mixed> $options
     */
    public function listJobs(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/jobs', $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a single live job by its ID.
     *
     * In Live 2.0 the job ID is the same as the corresponding CMS asset ID
     * created in the Media Module.
     *
     * @param array<string, mixed> $options
     */
    public function getJob(string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/jobs/{$jobId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update an existing job's configuration.  The job must be in an inactive
     * state — running jobs cannot be reconfigured.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function updateJob(string $jobId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'PUT',
            url:         $this->url("/jobs/{$jobId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Start a previously configured job.
     *
     * @param array<string, mixed> $options
     */
    public function startJob(string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'PUT',
            url:         $this->url("/jobs/{$jobId}/start", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Stop a running job.  The stop operation runs asynchronously — poll
     * getJob() (or subscribe to notifications) to confirm the
     * `state.processing_state` transition to `off`.
     *
     * @param array<string, mixed> $options
     */
    public function stopJob(string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'PUT',
            url:         $this->url("/jobs/{$jobId}/stop", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Delete a job.
     *
     * @param array<string, mixed> $options
     */
    public function deleteJob(string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/jobs/{$jobId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Playback
    // -------------------------------------------------------------------------

    /**
     * Issue a playback token for a job.  The returned token is then used to
     * resolve a CDN playback URL via generatePlaybackUrl().
     *
     * Common request fields:
     *   - manifest_format string  "hls" | "dash"
     *   - playlist_name   string
     *   - dvr             bool
     *   - low_latency     bool
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function createPlaybackToken(string $jobId, array $params = [], array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/playback/{$jobId}/token", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Resolve the CDN playback URL for a job using a previously-issued token.
     *
     * Note: this endpoint is account-less — the path is /v2/playback/{id}
     * and the token is passed as the `pt` query parameter.
     *
     * @param array<string, mixed> $options
     */
    public function generatePlaybackUrl(string $jobId, string $playbackToken, array $options = []): ApiResponse
    {
        Validator::validate(
            ['job_id' => $jobId, 'playback_token' => $playbackToken],
            ['job_id' => ['required' => true], 'playback_token' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         self::BASE . "/playback/{$jobId}",
            queryParams: ['pt' => $playbackToken],
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Notifications
    // -------------------------------------------------------------------------

    /**
     * List notification subscriptions for the account.
     *
     * @param array<string, mixed> $options
     */
    public function listAccountNotifications(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/notifications', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * List notification subscriptions for a specific job.
     *
     * @param array<string, mixed> $options
     */
    public function listJobNotifications(string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/jobs/{$jobId}/notifications", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Metrics
    // -------------------------------------------------------------------------

    /**
     * Retrieve metrics for a live job.
     *
     * @param array<string, mixed> $params  metric query parameters (names, time range, …)
     * @param array<string, mixed> $options
     */
    public function getJobMetrics(string $jobId, array $params = [], array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/jobs/{$jobId}/metrics", $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * List all metric names supported for a live job.
     *
     * @param array<string, mixed> $options
     */
    public function getSupportedMetrics(string $jobId, array $options = []): ApiResponse
    {
        Validator::validate(['job_id' => $jobId], ['job_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/jobs/{$jobId}/supported-metrics", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Live 2.0 paths embed the Video Cloud account ID:
     *   /v2/accounts/{accountId}/{path}
     *
     * @param array<string, mixed> $options
     */
    private function url(string $path, array $options = []): string
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        return self::BASE . "/accounts/{$accountId}" . $path;
    }
}
