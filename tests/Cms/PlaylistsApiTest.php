<?php

declare(strict_types=1);

namespace Brightcove\Tests\Cms;

use Brightcove\Cms\PlaylistsApi;
use Brightcove\Exceptions\ValidationException;
use Brightcove\Http\ApiResponse;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class PlaylistsApiTest extends ApiTestCase
{
    private function cmsBase(): string
    {
        return 'https://cms.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // list / count / listAll
    // -------------------------------------------------------------------------

    #[Test]
    public function listMakesGetToPlaylistsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlaylistsApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/playlists', $log[0]['url']);
    }

    #[Test]
    public function countMakesGetToCountsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['count' => 10]);
        (new PlaylistsApi($mock))->count();

        $this->assertSame($this->cmsBase() . '/counts/playlists', $log[0]['url']);
    }

    #[Test]
    public function listAllPaginatesCorrectly(): void
    {
        $callCount = 0;
        $mock      = $this->createMock(\Brightcove\Http\ApiClientInterface::class);
        $mock->method('getAccount')->willReturn($this->testAccount());
        $mock->method('request')
             ->willReturnCallback(function (string $method, string $url) use (&$callCount) {
                 $callCount++;
                 if (str_contains($url, '/counts/')) {
                     return new ApiResponse(200, $url, $method, ['count' => 50]);
                 }
                 return new ApiResponse(200, $url, $method, [['id' => 'pl' . $callCount]]);
             });

        (new PlaylistsApi($mock))->listAll();

        // 50 items / 100 default limit = 1 page + 1 count = 2 calls
        $this->assertSame(2, $callCount);
    }

    // -------------------------------------------------------------------------
    // get
    // -------------------------------------------------------------------------

    #[Test]
    public function getSinglePlaylistById(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'pl1']);
        (new PlaylistsApi($mock))->get('pl1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/playlists/pl1', $log[0]['url']);
    }

    #[Test]
    public function getMultiplePlaylistsByIdArray(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlaylistsApi($mock))->get(['pl1', 'pl2', 'pl3']);

        $this->assertStringContainsString('pl1,pl2,pl3', $log[0]['url']);
    }

    #[Test]
    public function getMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaylistsApi($mock))->get('');
    }

    // -------------------------------------------------------------------------
    // create
    // -------------------------------------------------------------------------

    #[Test]
    public function createMakesPostWithParams(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'pl-new']);
        (new PlaylistsApi($mock))->create(['name' => 'My List', 'type' => 'EXPLICIT']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/playlists', $log[0]['url']);
        $this->assertSame('EXPLICIT', $log[0]['body']['type']);
    }

    #[Test]
    public function createMissingNameThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaylistsApi($mock))->create(['type' => 'EXPLICIT']);
    }

    #[Test]
    public function createMissingTypeThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaylistsApi($mock))->create(['name' => 'Test']);
    }

    #[Test]
    public function createInvalidTypeThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaylistsApi($mock))->create(['name' => 'Test', 'type' => 'RANDOM_ORDER']);
    }

    // -------------------------------------------------------------------------
    // update / delete
    // -------------------------------------------------------------------------

    #[Test]
    public function updateMakesPatch(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'pl1']);
        (new PlaylistsApi($mock))->update('pl1', ['name' => 'Renamed']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/playlists/pl1', $log[0]['url']);
    }

    #[Test]
    public function updateFavoriteTypeMustBeBool(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaylistsApi($mock))->update('pl1', ['favorite' => 'yes']);
    }

    #[Test]
    public function updateVideoIdsMustBeArray(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlaylistsApi($mock))->update('pl1', ['video_ids' => 'v1,v2']);
    }

    #[Test]
    public function deleteMakesDeleteRequest(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new PlaylistsApi($mock))->delete('pl1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/playlists/pl1', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // Videos sub-resource
    // -------------------------------------------------------------------------

    #[Test]
    public function videosMakesGetToVideosEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlaylistsApi($mock))->videos('pl1');

        $this->assertSame($this->cmsBase() . '/playlists/pl1/videos', $log[0]['url']);
    }

    #[Test]
    public function videoCountMakesGetToCountsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['count' => 3]);
        (new PlaylistsApi($mock))->videoCount('pl1');

        $this->assertSame($this->cmsBase() . '/counts/playlists/pl1/videos', $log[0]['url']);
    }
}
