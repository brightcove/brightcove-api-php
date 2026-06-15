<?php

declare(strict_types=1);

namespace Brightcove\Tests\Experiences;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Experiences\ExperiencesApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class ExperiencesApiTest extends ApiTestCase
{
    private function experiencesBase(): string
    {
        return 'https://experiences.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    // -------------------------------------------------------------------------
    // list / get
    // -------------------------------------------------------------------------

    #[Test]
    public function listMakesGetToExperiencesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['items' => []]);
        (new ExperiencesApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/experiences', $log[0]['url']);
    }

    #[Test]
    public function listForwardsQueryParams(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->list(['q' => 'launch', 'limit' => 25]);

        $this->assertSame('launch', $log[0]['queryParams']['q']);
        $this->assertSame(25, $log[0]['queryParams']['limit']);
    }

    #[Test]
    public function getMakesGetToExperienceEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'exp1']);
        (new ExperiencesApi($mock))->get('exp1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/experiences/exp1', $log[0]['url']);
    }

    #[Test]
    public function getMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new ExperiencesApi($mock))->get('');
    }

    // -------------------------------------------------------------------------
    // create / update / delete
    // -------------------------------------------------------------------------

    #[Test]
    public function createMakesPostWithNameAndTemplate(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'exp1']);
        (new ExperiencesApi($mock))->create([
            'name'     => 'Conference',
            'template' => 'tpl-default',
        ]);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/experiences', $log[0]['url']);
        $this->assertSame('Conference', $log[0]['body']['name']);
        $this->assertSame('tpl-default', $log[0]['body']['template']);
    }

    #[Test]
    public function createMissingNameThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new ExperiencesApi($mock))->create(['template' => 'tpl1']);
    }

    #[Test]
    public function createMissingTemplateThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new ExperiencesApi($mock))->create(['name' => 'Without template']);
    }

    #[Test]
    public function updateMakesPatchToExperienceEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->update('exp1', ['name' => 'Renamed']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/experiences/exp1', $log[0]['url']);
        $this->assertSame('Renamed', $log[0]['body']['name']);
    }

    #[Test]
    public function updateMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new ExperiencesApi($mock))->update('', ['name' => 'X']);
    }

    #[Test]
    public function deleteMakesDeleteToExperienceEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->delete('exp1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/experiences/exp1', $log[0]['url']);
    }

    // -------------------------------------------------------------------------
    // publish / getPublished / restore
    // -------------------------------------------------------------------------

    #[Test]
    public function publishMakesPostToPublishEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->publish('exp1');

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame(
            $this->experiencesBase() . '/experiences/exp1/publish',
            $log[0]['url'],
        );
    }

    #[Test]
    public function getPublishedMakesGetToPublishedEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['url' => '...']);
        (new ExperiencesApi($mock))->getPublished('exp1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            $this->experiencesBase() . '/experiences/exp1/published',
            $log[0]['url'],
        );
    }

    #[Test]
    public function restoreMakesPostToRestoreEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->restore('exp1');

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame(
            $this->experiencesBase() . '/experiences/exp1/restore',
            $log[0]['url'],
        );
    }

    // -------------------------------------------------------------------------
    // Templates
    // -------------------------------------------------------------------------

    #[Test]
    public function listTemplatesMakesGetToTemplatesEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['items' => []]);
        (new ExperiencesApi($mock))->listTemplates();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/templates', $log[0]['url']);
    }

    #[Test]
    public function getTemplateMakesGetToTemplateEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'tpl1']);
        (new ExperiencesApi($mock))->getTemplate('tpl1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->experiencesBase() . '/templates/tpl1', $log[0]['url']);
    }

    #[Test]
    public function getTemplateMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new ExperiencesApi($mock))->getTemplate('');
    }

    // -------------------------------------------------------------------------
    // Account option forwarding
    // -------------------------------------------------------------------------

    #[Test]
    public function listForwardsAccountOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->list([], ['account' => 'secondary']);

        $this->assertSame('secondary', $log[0]['accountName']);
    }

    #[Test]
    public function listForwardsCacheOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new ExperiencesApi($mock))->list([], ['cache' => false]);

        $this->assertFalse($log[0]['useCache']);
    }
}
