<?php

declare(strict_types=1);

namespace Brightcove\Tests\Players;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Players\PlayersApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class PlayersApiTest extends ApiTestCase
{
    private function playersBase(): string
    {
        return 'https://players.api.brightcove.com/v2/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // list / get
    // -------------------------------------------------------------------------

    #[Test]
    public function listMakesGetToPlayersEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['items' => []]);
        (new PlayersApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players', $log[0]['url']);
    }

    #[Test]
    public function getMakesGetToPlayerEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'p1']);
        (new PlayersApi($mock))->get('p1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players/p1', $log[0]['url']);
    }

    #[Test]
    public function getMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlayersApi($mock))->get('');
    }

    // -------------------------------------------------------------------------
    // create / update / delete / publish
    // -------------------------------------------------------------------------

    #[Test]
    public function createMakesPostWithName(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'p1']);
        (new PlayersApi($mock))->create(['name' => 'My Player']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players', $log[0]['url']);
        $this->assertSame('My Player', $log[0]['body']['name']);
    }

    #[Test]
    public function createMissingNameThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlayersApi($mock))->create([]);
    }

    #[Test]
    public function updateMakesPatchToPlayerEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->update('p1', ['name' => 'Renamed']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players/p1', $log[0]['url']);
        $this->assertSame('Renamed', $log[0]['body']['name']);
    }

    #[Test]
    public function deleteMakesDeleteToPlayerEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->delete('p1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players/p1', $log[0]['url']);
    }

    #[Test]
    public function publishMakesPostToPublishEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['preview_url' => '...']);
        (new PlayersApi($mock))->publish('p1');

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players/p1/publish', $log[0]['url']);
    }

    #[Test]
    public function publishForwardsCommentInBody(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->publish('p1', ['comment' => ['comment' => 'release v1']]);

        $this->assertSame(['comment' => 'release v1'], $log[0]['body']);
    }

    #[Test]
    public function publishMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlayersApi($mock))->publish('');
    }

    // -------------------------------------------------------------------------
    // Configuration
    // -------------------------------------------------------------------------

    #[Test]
    public function getConfigurationDefaultsToMasterBranch(): void
    {
        [$mock, $log] = $this->mockApiClient(['plugins' => []]);
        (new PlayersApi($mock))->getConfiguration('p1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/players/p1/configuration/master',
            $log[0]['url'],
        );
    }

    #[Test]
    public function getConfigurationHonoursBranchOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->getConfiguration('p1', ['branch' => 'production']);

        $this->assertStringEndsWith('/configuration/production', $log[0]['url']);
    }

    #[Test]
    public function updateConfigurationMakesPatchToConfigurationEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->updateConfiguration('p1', ['plugins' => ['name' => 'iq']]);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/players/p1/configuration',
            $log[0]['url'],
        );
        $this->assertSame(['name' => 'iq'], $log[0]['body']['plugins']);
    }

    // -------------------------------------------------------------------------
    // Embeds (child players)
    // -------------------------------------------------------------------------

    #[Test]
    public function listEmbedsMakesGetToEmbedsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['items' => []]);
        (new PlayersApi($mock))->listEmbeds('p1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players/p1/embeds', $log[0]['url']);
    }

    #[Test]
    public function getEmbedMakesGetToEmbedEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'e1']);
        (new PlayersApi($mock))->getEmbed('p1', 'e1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/players/p1/embeds/e1',
            $log[0]['url'],
        );
    }

    #[Test]
    public function createEmbedMakesPostToEmbedsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'e1']);
        (new PlayersApi($mock))->createEmbed('p1', ['name' => 'mobile-variant']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/players/p1/embeds', $log[0]['url']);
        $this->assertSame('mobile-variant', $log[0]['body']['name']);
    }

    #[Test]
    public function updateEmbedConfigurationMakesPatchToEmbedConfigurationEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->updateEmbedConfiguration('p1', 'e1', ['autoplay' => true]);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/players/p1/embeds/e1/configuration',
            $log[0]['url'],
        );
        $this->assertTrue($log[0]['body']['autoplay']);
    }

    #[Test]
    public function publishEmbedMakesPostToEmbedPublishEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->publishEmbed('p1', 'e1');

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/players/p1/embeds/e1/publish',
            $log[0]['url'],
        );
    }

    #[Test]
    public function deleteEmbedMakesDeleteToEmbedEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->deleteEmbed('p1', 'e1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/players/p1/embeds/e1',
            $log[0]['url'],
        );
    }

    #[Test]
    public function getEmbedMissingIdsThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlayersApi($mock))->getEmbed('p1', '');
    }

    // -------------------------------------------------------------------------
    // Plugins
    // -------------------------------------------------------------------------

    #[Test]
    public function listPluginsMakesGetToPluginsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['items' => []]);
        (new PlayersApi($mock))->listPlugins();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->playersBase() . '/plugins', $log[0]['url']);
    }

    #[Test]
    public function getPluginMakesGetToPluginByNameEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['name' => 'iq']);
        (new PlayersApi($mock))->getPlugin('@brightcove/iq');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->playersBase() . '/plugins/@brightcove/iq',
            $log[0]['url'],
        );
    }

    #[Test]
    public function getPluginMissingNameThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new PlayersApi($mock))->getPlugin('');
    }

    // -------------------------------------------------------------------------
    // Account option forwarding
    // -------------------------------------------------------------------------

    #[Test]
    public function listForwardsAccountOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->list(['account' => 'secondary']);

        $this->assertSame('secondary', $log[0]['accountName']);
    }

    #[Test]
    public function listForwardsCacheOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new PlayersApi($mock))->list(['cache' => false]);

        $this->assertFalse($log[0]['useCache']);
    }
}
