<?php

declare(strict_types=1);

namespace Brightcove\Tests\Sites;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Sites\SitesApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class SitesApiTest extends ApiTestCase
{
    private function sitesBase(): string
    {
        return 'https://gallery.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // list / get
    // -------------------------------------------------------------------------

    #[Test]
    public function listMakesGetToSitesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['items' => []]);
        (new SitesApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites', $log[0]['url']);
    }

    #[Test]
    public function listForwardsQueryParams(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->list(['q' => 'launch', 'limit' => 25]);

        $this->assertSame('launch', $log[0]['queryParams']['q']);
        $this->assertSame(25, $log[0]['queryParams']['limit']);
    }

    #[Test]
    public function getMakesGetToSiteEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'site1']);
        (new SitesApi($mock))->get('site1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1', $log[0]['url']);
    }

    #[Test]
    public function getMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new SitesApi($mock))->get('');
    }

    // -------------------------------------------------------------------------
    // create / update / delete / duplicate
    // -------------------------------------------------------------------------

    #[Test]
    public function createMakesPostWithRequiredFields(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'site1']);
        (new SitesApi($mock))->create([
            'name'     => 'Reel',
            'template' => 'vertical_videos_ipx',
            'theme'    => 'default',
        ]);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites', $log[0]['url']);
        $this->assertSame('vertical_videos_ipx', $log[0]['body']['template']);
    }

    #[Test]
    public function createMissingThemeThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new SitesApi($mock))->create(['name' => 'Reel', 'template' => 'vertical_videos_ipx']);
    }

    #[Test]
    public function updateMakesPutToSiteEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->update('site1', ['name' => 'Renamed']);

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1', $log[0]['url']);
        $this->assertSame('Renamed', $log[0]['body']['name']);
    }

    #[Test]
    public function deleteMakesDeleteToSiteEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->delete('site1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1', $log[0]['url']);
    }

    #[Test]
    public function duplicateMakesPostToDuplicateAction(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'site2']);
        (new SitesApi($mock))->duplicate('site1', ['overwriteFields' => ['name' => 'Copy']]);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1/actions/duplicate', $log[0]['url']);
        $this->assertSame('Copy', $log[0]['body']['overwriteFields']['name']);
    }

    // -------------------------------------------------------------------------
    // publish / unpublish
    // -------------------------------------------------------------------------

    #[Test]
    public function publishMakesPutWithPublishFlag(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->publish('site1');

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1', $log[0]['url']);
        $this->assertSame('true', $log[0]['queryParams']['publish']);
    }

    #[Test]
    public function unpublishMakesPutWithUnpublishFlag(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->unpublish('site1');

        $this->assertSame('PUT', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1', $log[0]['url']);
        $this->assertSame('true', $log[0]['queryParams']['unpublish']);
    }

    // -------------------------------------------------------------------------
    // urls / videos
    // -------------------------------------------------------------------------

    #[Test]
    public function urlsMakesGetToUrlsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['https://abc.ipx.example.test']);
        (new SitesApi($mock))->urls('site1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1/urls', $log[0]['url']);
    }

    #[Test]
    public function urlsForwardsOnlyActiveAsString(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->urls('site1', ['onlyActive' => true]);

        $this->assertSame('true', $log[0]['queryParams']['onlyActive']);
    }

    #[Test]
    public function videosMakesGetToSiteVideosSearchEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->videos('site1', ['page' => 0, 'count' => 20]);

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1/videos', $log[0]['url']);
        $this->assertSame(20, $log[0]['queryParams']['count']);
    }

    #[Test]
    public function siteVideosMakesGetToSiteVideosEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SitesApi($mock))->siteVideos('site1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->sitesBase() . '/sites/site1/sitevideos', $log[0]['url']);
    }
}
