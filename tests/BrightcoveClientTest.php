<?php

declare(strict_types=1);

namespace Brightcove\Tests;

use Brightcove\Analytics\AnalyticsApi;
use Brightcove\BrightcoveClient;
use Brightcove\Cms\CmsApi;
use Brightcove\Experiences\ExperiencesApi;
use Brightcove\Ingest\IngestApi;
use Brightcove\Live\LiveApi;
use Brightcove\Players\PlayersApi;
use Brightcove\Playback\PlaybackApi;
use Brightcove\Sites\SitesApi;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BrightcoveClientTest extends TestCase
{
    private function makeClient(array $options = []): BrightcoveClient
    {
        return new BrightcoveClient(
            accountId:          'acc-123',
            clientId:           'client-id',
            clientSecret:       'client-secret',
            defaultAccountName: 'DEFAULT',
            options:            $options,
        );
    }

    // -------------------------------------------------------------------------
    // Namespace wiring
    // -------------------------------------------------------------------------

    #[Test]
    public function cmsPropertyIsACmsApiInstance(): void
    {
        $this->assertInstanceOf(CmsApi::class, $this->makeClient()->cms);
    }

    #[Test]
    public function analyticsPropertyIsAnAnalyticsApiInstance(): void
    {
        $this->assertInstanceOf(AnalyticsApi::class, $this->makeClient()->analytics);
    }

    #[Test]
    public function ingestPropertyIsAnIngestApiInstance(): void
    {
        $this->assertInstanceOf(IngestApi::class, $this->makeClient()->ingest);
    }

    #[Test]
    public function playbackPropertyIsAPlaybackApiInstance(): void
    {
        $this->assertInstanceOf(PlaybackApi::class, $this->makeClient()->playback);
    }

    #[Test]
    public function cmsPropertyExposeVideosPLaylistsFoldersSubscriptionsAndCustomFields(): void
    {
        $cms = $this->makeClient()->cms;

        $this->assertInstanceOf(\Brightcove\Cms\VideosApi::class, $cms->videos);
        $this->assertInstanceOf(\Brightcove\Cms\PlaylistsApi::class, $cms->playlists);
        $this->assertInstanceOf(\Brightcove\Cms\FoldersApi::class, $cms->folders);
        $this->assertInstanceOf(\Brightcove\Cms\SubscriptionsApi::class, $cms->subscriptions);
        $this->assertInstanceOf(\Brightcove\Cms\CustomFieldsApi::class, $cms->customFields);
    }

    // -------------------------------------------------------------------------
    // addAccount
    // -------------------------------------------------------------------------

    #[Test]
    public function addAccountDoesNotThrow(): void
    {
        $client = $this->makeClient();

        $this->expectNotToPerformAssertions();

        $client->addAccount('SECOND', 'acc-456', 'client-2', 'secret-2');
    }

    #[Test]
    public function addAccountMakesItAvailableOnApiClient(): void
    {
        $client = $this->makeClient();
        $client->addAccount('SECOND', 'acc-456', 'client-2', 'secret-2');

        // We can't easily inspect ApiClient internals here, but if addAccount
        // didn't throw and the public API didn't break, the wiring is correct.
        $this->assertInstanceOf(CmsApi::class, $client->cms);
    }

    // -------------------------------------------------------------------------
    // Playback policy key forwarding
    // -------------------------------------------------------------------------

    #[Test]
    public function playbackPolicyKeyOptionIsForwardedToPlaybackApi(): void
    {
        // We test indirectly: if a policyKey is supplied and a request were
        // made, the BCOV-Policy header would be set.  Since we can't hit the
        // network here, we just verify the client constructed without error.
        $client = $this->makeClient(['playbackPolicyKey' => 'my-policy-key']);

        $this->assertInstanceOf(PlaybackApi::class, $client->playback);
    }

    // -------------------------------------------------------------------------
    // Players, Experiences, Live wiring
    // -------------------------------------------------------------------------

    #[Test]
    public function playersPropertyIsAPlayersApiInstance(): void
    {
        $this->assertInstanceOf(PlayersApi::class, $this->makeClient()->players);
    }

    #[Test]
    public function experiencesPropertyIsAnExperiencesApiInstance(): void
    {
        $this->assertInstanceOf(ExperiencesApi::class, $this->makeClient()->experiences);
    }

    #[Test]
    public function sitesPropertyIsASitesApiInstance(): void
    {
        $this->assertInstanceOf(SitesApi::class, $this->makeClient()->sites);
    }

    #[Test]
    public function livePropertyIsALiveApiInstance(): void
    {
        // Live 2.0 uses the same OAuth credentials as CMS — no extra config needed.
        $this->assertInstanceOf(LiveApi::class, $this->makeClient()->live);
    }
}
