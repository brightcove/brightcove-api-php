<?php

declare(strict_types=1);

namespace Brightcove\Tests\Cms;

use Brightcove\Cms\LabelsApi;
use Brightcove\Exceptions\ValidationException;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class LabelsApiTest extends ApiTestCase
{
    private function cmsBase(): string
    {
        return 'https://cms.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    #[Test]
    public function listMakesGetToLabelsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['labels' => ['/Sports']]);
        (new LabelsApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/labels', $log[0]['url']);
        $this->assertTrue($log[0]['useCache']);
    }

    #[Test]
    public function createMakesPostWithPath(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'l1']);
        (new LabelsApi($mock))->create(['path' => '/Sports/Football']);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/labels', $log[0]['url']);
        $this->assertSame('/Sports/Football', $log[0]['body']['path']);
        $this->assertFalse($log[0]['useCache']);
    }

    #[Test]
    public function createMissingPathThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new LabelsApi($mock))->create(['name' => 'no path']);
    }

    #[Test]
    public function updateMakesPatchToByPathEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['path' => '/Sports/Soccer']);
        (new LabelsApi($mock))->update('/Sports/Football', ['new_label' => 'Soccer']);

        $this->assertSame('PATCH', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/labels/by_path//Sports/Football', $log[0]['url']);
        $this->assertSame('Soccer', $log[0]['body']['new_label']);
    }

    #[Test]
    public function byPathKeepsTheLeadingSlashAndAnyTrailingSlash(): void
    {
        [$mock, $log] = $this->mockApiClient(['path' => '/Sports/Football/']);
        (new LabelsApi($mock))->update('/Sports/Football/', ['new_label' => 'Soccer']);

        $this->assertSame($this->cmsBase() . '/labels/by_path//Sports/Football/', $log[0]['url']);
    }

    #[Test]
    public function updateMissingNewLabelThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new LabelsApi($mock))->update('/Sports', []);
    }

    #[Test]
    public function deleteMakesDeleteToByPathEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new LabelsApi($mock))->delete('/Sports/Football');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/labels/by_path//Sports/Football', $log[0]['url']);
        $this->assertFalse($log[0]['useCache']);
    }

    #[Test]
    public function byPathEncodesEachSegmentButPreservesHierarchy(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new LabelsApi($mock))->delete('/News & Events/Live');

        $this->assertSame(
            $this->cmsBase() . '/labels/by_path//News%20%26%20Events/Live',
            $log[0]['url'],
        );
    }
}
