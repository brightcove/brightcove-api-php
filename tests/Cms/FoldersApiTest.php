<?php

declare(strict_types=1);

namespace Brightcove\Tests\Cms;

use Brightcove\Cms\FoldersApi;
use Brightcove\Exceptions\ValidationException;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class FoldersApiTest extends ApiTestCase
{
    private function cmsBase(): string
    {
        return 'https://cms.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // Folder CRUD
    // -------------------------------------------------------------------------

    #[Test]
    public function listMakesGetToFoldersEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new FoldersApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders', $log[0]['url']);
    }

    #[Test]
    public function getMakesGetToFolderEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'f1']);
        (new FoldersApi($mock))->get('f1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders/f1', $log[0]['url']);
    }

    #[Test]
    public function getMissingFolderIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new FoldersApi($mock))->get('');
    }

    #[Test]
    public function createMakesPostWithName(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'f-new']);
        (new FoldersApi($mock))->create(['name' => 'Marketing']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders', $log[0]['url']);
        $this->assertSame('Marketing', $log[0]['body']['name']);
    }

    #[Test]
    public function createMissingNameThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new FoldersApi($mock))->create([]);
    }

    #[Test]
    public function updateMakesPatchToFolderEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'f1']);
        (new FoldersApi($mock))->update('f1', ['name' => 'New Name']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders/f1', $log[0]['url']);
    }

    #[Test]
    public function deleteMakesDeleteToFolderEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new FoldersApi($mock))->delete('f1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders/f1', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // Videos sub-resource
    // -------------------------------------------------------------------------

    #[Test]
    public function listVideosMakesGetToFolderVideosEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new FoldersApi($mock))->listVideos('f1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders/f1/videos', $log[0]['url']);
    }

    #[Test]
    public function listVideosForwardsQueryParams(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new FoldersApi($mock))->listVideos('f1', ['limit' => 10, 'offset' => 20]);

        $this->assertSame(['limit' => 10, 'offset' => 20], $log[0]['queryParams']);
    }

    #[Test]
    public function listVideosAppliesRequestOptionsFromThirdArgument(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new FoldersApi($mock))->listVideos(
            'f1',
            ['limit' => 10],
            ['account' => 'partner', 'cache' => false],
        );

        $this->assertSame(['limit' => 10], $log[0]['queryParams']);
        $this->assertSame('partner', $log[0]['accountName']);
        $this->assertFalse($log[0]['useCache']);
    }

    #[Test]
    public function listVideosDefaultsToCacheAndDefaultAccount(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new FoldersApi($mock))->listVideos('f1');

        $this->assertSame([], $log[0]['queryParams']);
        $this->assertNull($log[0]['accountName']);
        $this->assertTrue($log[0]['useCache']);
    }

    #[Test]
    public function addVideoMakesPutToFolderVideoEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new FoldersApi($mock))->addVideo('f1', 'vid123');

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders/f1/videos/vid123', $log[0]['url']);
    }

    #[Test]
    public function addVideoMissingFolderIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new FoldersApi($mock))->addVideo('', 'vid123');
    }

    #[Test]
    public function addVideoMissingVideoIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new FoldersApi($mock))->addVideo('f1', '');
    }

    #[Test]
    public function removeVideoMakesDeleteToFolderVideoEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new FoldersApi($mock))->removeVideo('f1', 'vid123');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/folders/f1/videos/vid123', $log[0]['url']);
    }
}
