<?php

declare(strict_types=1);

namespace Brightcove\Tests\Cms;

use Brightcove\Cms\CustomFieldsApi;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class CustomFieldsApiTest extends ApiTestCase
{
    #[Test]
    public function listMakesGetToVideoFieldsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new CustomFieldsApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame(
            'https://cms.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID . '/video_fields',
            $log[0]['url'],
        );
    }

    #[Test]
    public function listForwardsCacheOption(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new CustomFieldsApi($mock))->list(['cache' => false]);

        $this->assertFalse($log[0]['useCache']);
    }
}
