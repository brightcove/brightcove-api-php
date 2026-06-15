<?php

declare(strict_types=1);

namespace Brightcove\Tests\Playback;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Playback\PlaybackApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class PlaybackApiTest extends ApiTestCase
{
    private function playbackBase(): string
    {
        return 'https://playback.api.brightcove.com/playback/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // Authentication
    // -------------------------------------------------------------------------

    #[Test]
    public function policyKeyUsedAsBcovPolicyHeader(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'v1']);
        $api = new PlaybackApi($mock, 'my-policy-key');
        $api->getVideo('vid123');

        $this->assertSame(
            ['Authorization' => 'BCOV-Policy my-policy-key'],
            $log[0]['authHeaders'],
        );
    }

    #[Test]
    public function noPolicyKeyResultsInEmptyAuthHeaders(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'v1']);
        $api = new PlaybackApi($mock);
        $api->getVideo('vid123');

        $this->assertSame([], $log[0]['authHeaders']);
    }

    // -------------------------------------------------------------------------
    // Videos
    // -------------------------------------------------------------------------

    #[Test]
    public function getVideoMakesGetToVideoEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'vid123']);
        (new PlaybackApi($mock))->getVideo('vid123');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playbackBase() . '/videos/vid123', $log[0]['url']);
    }

    #[Test]
    public function getVideoMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaybackApi($mock))->getVideo('');
    }

    #[Test]
    public function getVideoByReferenceIdPrefixesRefInUrl(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'vid123']);
        (new PlaybackApi($mock))->getVideoByReferenceId('my-ref-id');

        $this->assertStringContainsString('/videos/ref:my-ref-id', $log[0]['url']);
    }

    #[Test]
    public function getVideoByReferenceIdMissingRefThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaybackApi($mock))->getVideoByReferenceId('');
    }

    #[Test]
    public function searchVideosMakesGetToVideosEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlaybackApi($mock))->searchVideos(['q' => 'cats']);

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playbackBase() . '/videos', $log[0]['url']);
        $this->assertSame('cats', $log[0]['queryParams']['q']);
    }

    // -------------------------------------------------------------------------
    // Playlists
    // -------------------------------------------------------------------------

    #[Test]
    public function getPlaylistMakesGetToPlaylistEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'pl1']);
        (new PlaybackApi($mock))->getPlaylist('pl1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playbackBase() . '/playlists/pl1', $log[0]['url']);
    }

    #[Test]
    public function getPlaylistMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaybackApi($mock))->getPlaylist('');
    }

    #[Test]
    public function getPlaylistByReferenceIdPrefixesRefInUrl(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'pl1']);
        (new PlaybackApi($mock))->getPlaylistByReferenceId('my-list-ref');

        $this->assertStringContainsString('/playlists/ref:my-list-ref', $log[0]['url']);
    }

    #[Test]
    public function getPlaylistByReferenceIdMissingRefThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaybackApi($mock))->getPlaylistByReferenceId('');
    }

    // -------------------------------------------------------------------------
    // Policy key propagated to all methods
    // -------------------------------------------------------------------------

    #[Test]
    public function policyKeyPropagatedToGetPlaylist(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'pl1']);
        (new PlaybackApi($mock, 'pol-key'))->getPlaylist('pl1');

        $this->assertSame(['Authorization' => 'BCOV-Policy pol-key'], $log[0]['authHeaders']);
    }

    #[Test]
    public function policyKeyPropagatedToSearchVideos(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlaybackApi($mock, 'pol-key'))->searchVideos();

        $this->assertSame(['Authorization' => 'BCOV-Policy pol-key'], $log[0]['authHeaders']);
    }
}
