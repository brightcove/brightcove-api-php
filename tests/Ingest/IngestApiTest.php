<?php

declare(strict_types=1);

namespace Brightcove\Tests\Ingest;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Ingest\IngestApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class IngestApiTest extends ApiTestCase
{
    private function ingestBase(): string
    {
        return 'https://ingest.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // ingest
    // -------------------------------------------------------------------------

    #[Test]
    public function ingestMakesPostToIngestRequestsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'job123']);
        (new IngestApi($mock))->ingest('vid123', [
            'profile' => 'multi-platform-standard-static',
            'master'  => ['url' => 'https://example.com/source.mp4'],
        ]);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame(
            $this->ingestBase() . '/videos/vid123/ingest-requests',
            $log[0]['url'],
        );
    }

    #[Test]
    public function ingestPassesProfileAndMasterInBody(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'job123']);
        (new IngestApi($mock))->ingest('vid123', [
            'profile' => 'multi-platform-standard-static',
            'master'  => ['url' => 'https://example.com/source.mp4'],
        ]);

        $this->assertSame('multi-platform-standard-static', $log[0]['body']['profile']);
        $this->assertSame('https://example.com/source.mp4', $log[0]['body']['master']['url']);
    }

    #[Test]
    public function ingestMissingVideoIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new IngestApi($mock))->ingest('', [
            'profile' => 'multi-platform-standard-static',
            'master'  => ['url' => 'https://example.com/source.mp4'],
        ]);
    }

    #[Test]
    public function ingestMissingProfileThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new IngestApi($mock))->ingest('vid123', [
            'master' => ['url' => 'https://example.com/source.mp4'],
        ]);
    }

    #[Test]
    public function ingestMissingMasterThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new IngestApi($mock))->ingest('vid123', [
            'profile' => 'multi-platform-standard-static',
        ]);
    }

    #[Test]
    public function ingestMasterMustBeMap(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new IngestApi($mock))->ingest('vid123', [
            'profile' => 'multi-platform-standard-static',
            'master'  => 'https://example.com/source.mp4', // string instead of map
        ]);
    }

    // -------------------------------------------------------------------------
    // getJob
    // -------------------------------------------------------------------------

    #[Test]
    public function getJobMakesGetToIngestJobEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'job123', 'status' => 'processing']);
        (new IngestApi($mock))->getJob('vid123', 'job123');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->ingestBase() . '/videos/vid123/ingest-requests/job123',
            $log[0]['url'],
        );
    }

    #[Test]
    public function getJobMissingJobIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new IngestApi($mock))->getJob('vid123', '');
    }

    // -------------------------------------------------------------------------
    // listJobs
    // -------------------------------------------------------------------------

    #[Test]
    public function listJobsMakesGetToIngestRequestsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new IngestApi($mock))->listJobs('vid123');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->ingestBase() . '/videos/vid123/ingest-requests',
            $log[0]['url'],
        );
    }

    #[Test]
    public function listJobsMissingVideoIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new IngestApi($mock))->listJobs('');
    }
}
