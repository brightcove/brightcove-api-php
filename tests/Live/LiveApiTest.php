<?php

declare(strict_types=1);

namespace Brightcove\Tests\Live;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Live\LiveApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class LiveApiTest extends ApiTestCase
{
    private function liveBase(): string
    {
        return 'https://api.live.brightcove.com/v2/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // Authentication — Live 2.0 uses standard OAuth Bearer (no custom headers)
    // -------------------------------------------------------------------------

    #[Test]
    public function usesStandardOAuthAuthorization(): void
    {
        [$mock, $log] = $this->mockApiClient(['jobs' => []]);
        (new LiveApi($mock))->listJobs();

        // Empty authHeaders ⇒ ApiClient injects the default Bearer token.
        $this->assertSame([], $log[0]['authHeaders']);
    }

    // -------------------------------------------------------------------------
    // Jobs
    // -------------------------------------------------------------------------

    #[Test]
    public function createJobMakesPostToJobsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'j1']);
        (new LiveApi($mock))->createJob([
            'name'   => 'My Live Job',
            'region' => 'us-east-1',
            'input'  => ['protocol' => 'rtmp'],
            'outputs' => ['video' => [], 'audio' => []],
        ]);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs', $log[0]['url']);
        $this->assertSame('My Live Job', $log[0]['body']['name']);
        $this->assertSame('us-east-1', $log[0]['body']['region']);
    }

    #[Test]
    public function listJobsMakesGetToJobsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['jobs' => []]);
        (new LiveApi($mock))->listJobs(['page_size' => 50]);

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs', $log[0]['url']);
        $this->assertSame(50, $log[0]['queryParams']['page_size']);
    }

    #[Test]
    public function getJobMakesGetToJobEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'j1']);
        (new LiveApi($mock))->getJob('j1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs/j1', $log[0]['url']);
    }

    #[Test]
    public function getJobMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new LiveApi($mock))->getJob('');
    }

    #[Test]
    public function updateJobMakesPutToJobEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->updateJob('j1', ['name' => 'Renamed']);

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs/j1', $log[0]['url']);
        $this->assertSame('Renamed', $log[0]['body']['name']);
    }

    #[Test]
    public function startJobMakesPutToStartEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'j1']);
        (new LiveApi($mock))->startJob('j1');

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs/j1/start', $log[0]['url']);
    }

    #[Test]
    public function stopJobMakesPutToStopEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'j1']);
        (new LiveApi($mock))->stopJob('j1');

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs/j1/stop', $log[0]['url']);
    }

    #[Test]
    public function deleteJobMakesDeleteToJobEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->deleteJob('j1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/jobs/j1', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // Playback
    // -------------------------------------------------------------------------

    #[Test]
    public function createPlaybackTokenMakesPostToTokenEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['token' => 'eyJ...']);
        (new LiveApi($mock))->createPlaybackToken('j1', ['manifest_format' => 'hls']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame(
            $this->liveBase() . '/playback/j1/token',
            $log[0]['url'],
        );
        $this->assertSame('hls', $log[0]['body']['manifest_format']);
    }

    #[Test]
    public function generatePlaybackUrlMakesGetToAccountlessPlaybackEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['url' => 'https://...']);
        (new LiveApi($mock))->generatePlaybackUrl('j1', 'tok-abc');

        $this->assertSame('GET', $log[0]['method']);
        // Note: this endpoint is account-less — no /accounts/{id} segment.
        $this->assertSame(
            'https://api.live.brightcove.com/v2/playback/j1',
            $log[0]['url'],
        );
        $this->assertSame('tok-abc', $log[0]['queryParams']['pt']);
    }

    #[Test]
    public function generatePlaybackUrlMissingTokenThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new LiveApi($mock))->generatePlaybackUrl('j1', '');
    }

    // -------------------------------------------------------------------------
    // Notifications
    // -------------------------------------------------------------------------

    #[Test]
    public function listAccountNotificationsMakesGetToNotificationsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->listAccountNotifications();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->liveBase() . '/notifications', $log[0]['url']);
    }

    #[Test]
    public function listJobNotificationsMakesGetToJobNotificationsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->listJobNotifications('j1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->liveBase() . '/jobs/j1/notifications',
            $log[0]['url'],
        );
    }

    #[Test]
    public function listJobNotificationsMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new LiveApi($mock))->listJobNotifications('');
    }

    // -------------------------------------------------------------------------
    // Metrics
    // -------------------------------------------------------------------------

    #[Test]
    public function getJobMetricsMakesGetToMetricsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->getJobMetrics('j1', ['metric' => 'video_bitrate']);

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->liveBase() . '/jobs/j1/metrics',
            $log[0]['url'],
        );
        $this->assertSame('video_bitrate', $log[0]['queryParams']['metric']);
    }

    #[Test]
    public function getSupportedMetricsMakesGetToSupportedMetricsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->getSupportedMetrics('j1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->liveBase() . '/jobs/j1/supported-metrics',
            $log[0]['url'],
        );
    }

    // -------------------------------------------------------------------------
    // Cross-cutting
    // -------------------------------------------------------------------------

    #[Test]
    public function jobsAreNotCachedByDefault(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->listJobs();

        $this->assertFalse($log[0]['useCache']);
    }

    #[Test]
    public function listJobsForwardsAccountOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new LiveApi($mock))->listJobs([], ['account' => 'secondary']);

        $this->assertSame('secondary', $log[0]['accountName']);
    }
}
