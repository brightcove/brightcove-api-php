<?php

declare(strict_types=1);

namespace Brightcove\Tests\Cms;

use Brightcove\Cms\VideosApi;
use Brightcove\Exceptions\ValidationException;
use Brightcove\Http\ApiResponse;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class VideosApiTest extends ApiTestCase
{
    private function cmsBase(): string
    {
        return 'https://cms.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // list / count / listAll
    // -------------------------------------------------------------------------

    #[Test]
    public function listMakesGetToVideosEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos', $log[0]['url']);
    }

    #[Test]
    public function listPassesQueryParams(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->list(['q' => 'test', 'limit' => 5]);

        $this->assertSame(['q' => 'test', 'limit' => 5], $log[0]['queryParams']);
    }

    #[Test]
    public function countMakesGetToCountsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['count' => 42]);
        (new VideosApi($mock))->count();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/counts/videos', $log[0]['url']);
    }

    #[Test]
    public function listAllPaginatesUsingCountThenFetchesAllPages(): void
    {
        $callCount = 0;
        $mock      = $this->createMock(\Brightcove\Http\ApiClientInterface::class);
        $mock->method('getAccount')->willReturn($this->testAccount());
        $mock->method('request')
             ->willReturnCallback(function (string $method, string $url, array $queryParams = []) use (&$callCount) {
                 $callCount++;
                 // First call is counts, subsequent are pages
                 if (str_contains($url, '/counts/')) {
                     return new ApiResponse(200, $url, $method, ['count' => 150]);
                 }
                 return new ApiResponse(200, $url, $method, [['id' => 'v' . $callCount]]);
             });

        $response = (new VideosApi($mock))->listAll(['limit' => 100]);

        // 150 videos / 100 per page = 2 page requests + 1 count = 3 total calls
        $this->assertSame(3, $callCount);
        $this->assertCount(2, $response->data);
    }

    // -------------------------------------------------------------------------
    // get
    // -------------------------------------------------------------------------

    #[Test]
    public function getMakesGetToVideoEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'vid123', 'name' => 'Test']);
        (new VideosApi($mock))->get('vid123');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/vid123', $log[0]['url']);
    }

    #[Test]
    public function getMissingVideoIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new VideosApi($mock))->get('');
    }

    #[Test]
    public function getWithSourcesOptionMergesSourcesIntoResponse(): void
    {
        $callLog = [];
        $mock    = $this->createMock(\Brightcove\Http\ApiClientInterface::class);
        $mock->method('getAccount')->willReturn($this->testAccount());
        $mock->method('request')
             ->willReturnCallback(function (string $method, string $url) use (&$callLog) {
                 $callLog[] = $url;
                 if (str_contains($url, '/sources')) {
                     return new ApiResponse(200, $url, $method, [['src' => 'http://example.com/vid.mp4']]);
                 }
                 return new ApiResponse(200, $url, $method, ['id' => 'vid123', 'name' => 'Test']);
             });

        $response = (new VideosApi($mock))->get('vid123', ['withSources' => true]);

        $this->assertArrayHasKey('sources', $response->data);
        $this->assertSame('http://example.com/vid.mp4', $response->data['sources'][0]['src']);
    }

    #[Test]
    public function getWithAudioTracksOptionMergesTracksIntoResponse(): void
    {
        $mock = $this->createMock(\Brightcove\Http\ApiClientInterface::class);
        $mock->method('getAccount')->willReturn($this->testAccount());
        $mock->method('request')
             ->willReturnCallback(function (string $method, string $url) {
                 if (str_contains($url, '/audio_tracks')) {
                     return new ApiResponse(200, $url, $method, [['id' => 'track1']]);
                 }
                 return new ApiResponse(200, $url, $method, ['id' => 'vid123']);
             });

        $response = (new VideosApi($mock))->get('vid123', ['withAudioTracks' => true]);

        $this->assertArrayHasKey('audio_tracks', $response->data);
    }

    // -------------------------------------------------------------------------
    // create / update / delete
    // -------------------------------------------------------------------------

    #[Test]
    public function createMakesPostToVideosEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'new-vid']);
        (new VideosApi($mock))->create(['name' => 'My Video']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos', $log[0]['url']);
        $this->assertSame('My Video', $log[0]['body']['name']);
    }

    #[Test]
    public function createMissingNameThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new VideosApi($mock))->create([]);
    }

    #[Test]
    public function createInvalidStateThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new VideosApi($mock))->create(['name' => 'Test', 'state' => 'PENDING']);
    }

    #[Test]
    public function createTagsMustBeAnArray(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new VideosApi($mock))->create(['name' => 'Test', 'tags' => 'not-an-array']);
    }

    #[Test]
    public function updateMakesPatchToVideoEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'vid123']);
        (new VideosApi($mock))->update('vid123', ['name' => 'Updated']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/vid123', $log[0]['url']);
        $this->assertSame('Updated', $log[0]['body']['name']);
    }

    #[Test]
    public function deleteMakesDeleteToVideoEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new VideosApi($mock))->delete('vid123');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/vid123', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // Sub-resources
    // -------------------------------------------------------------------------

    #[Test]
    public function sourcesMakesGetToSourcesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->sources('vid123');

        $this->assertSame($this->cmsBase() . '/videos/vid123/sources', $log[0]['url']);
    }

    #[Test]
    public function audioTracksMakesGetToAudioTracksEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->audioTracks('vid123');

        $this->assertSame($this->cmsBase() . '/videos/vid123/audio_tracks', $log[0]['url']);
    }

    #[Test]
    public function imagesMakesGetToImagesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->images('vid123');

        $this->assertSame($this->cmsBase() . '/videos/vid123/images', $log[0]['url']);
    }

    #[Test]
    public function digitalMasterMakesGetToDigitalMasterEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->digitalMaster('vid123');

        $this->assertSame($this->cmsBase() . '/videos/vid123/digital_master', $log[0]['url']);
    }

    #[Test]
    public function archiveMakesGetToArchiveEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->archive('vid123');

        $this->assertSame($this->cmsBase() . '/videos/vid123/archive', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // References
    // -------------------------------------------------------------------------

    #[Test]
    public function getReferencesMakesGetToReferencesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->getReferences('vid123');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/vid123/references', $log[0]['url']);
    }

    #[Test]
    public function removeReferencesMakesDeleteToReferencesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new VideosApi($mock))->removeReferences('vid123');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/vid123/references', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // Option passthrough
    // -------------------------------------------------------------------------

    #[Test]
    public function accountOptionIsForwardedToApiClient(): void
    {
        $otherAccount = new \Brightcove\Account('other-id', 'c', 's', 'OTHER');
        $mock = $this->createMock(\Brightcove\Http\ApiClientInterface::class);
        $mock->method('getAccount')
             ->willReturnCallback(fn(?string $name) => $name === 'OTHER' ? $otherAccount : $this->testAccount());
        $log = [];
        $mock->method('request')
             ->willReturnCallback(function (...$args) use (&$log) {
                 $log[] = $args;
                 return new ApiResponse(200, '', 'GET', []);
             });

        (new VideosApi($mock))->list([], ['account' => 'OTHER']);

        // URL should contain the other account's ID
        $this->assertStringContainsString('other-id', $log[0][1]);
    }

    // -------------------------------------------------------------------------
    // Multilingual variants
    // -------------------------------------------------------------------------

    #[Test]
    public function variantsMakesGetToVariantsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new VideosApi($mock))->variants('v1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/v1/variants', $log[0]['url']);
    }

    #[Test]
    public function getVariantMakesGetToLanguageEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['language' => 'es']);
        (new VideosApi($mock))->getVariant('v1', 'es');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/v1/variants/es', $log[0]['url']);
    }

    #[Test]
    public function createVariantMakesPostWithLanguage(): void
    {
        [$mock, $log] = $this->mockApiClient(['language' => 'es']);
        (new VideosApi($mock))->createVariant('v1', ['language' => 'es', 'name' => 'Hola']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/v1/variants', $log[0]['url']);
        $this->assertSame('es', $log[0]['body']['language']);
        $this->assertFalse($log[0]['useCache']);
    }

    #[Test]
    public function createVariantMissingLanguageThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(\Brightcove\Exceptions\ValidationException::class);

        (new VideosApi($mock))->createVariant('v1', ['name' => 'no language']);
    }

    #[Test]
    public function updateVariantMakesPatchToLanguageEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['language' => 'es']);
        (new VideosApi($mock))->updateVariant('v1', 'es', ['name' => 'Hola']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/videos/v1/variants/es', $log[0]['url']);
        $this->assertSame('Hola', $log[0]['body']['name']);
        $this->assertFalse($log[0]['useCache']);
    }
}
