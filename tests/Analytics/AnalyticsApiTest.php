<?php

declare(strict_types=1);

namespace Brightcove\Tests\Analytics;

use Brightcove\Analytics\AnalyticsApi;
use Brightcove\Exceptions\ValidationException;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class AnalyticsApiTest extends ApiTestCase
{
    #[Test]
    public function queryMakesGetToAnalyticsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['item_count' => 5, 'items' => []]);
        (new AnalyticsApi($mock))->query(['dimensions' => 'video']);

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame('https://analytics.api.brightcove.com/v1/data', $log[0]['url']);
    }

    #[Test]
    public function queryAutoInjectsAccountIdAsQueryParam(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new AnalyticsApi($mock))->query(['dimensions' => 'video']);

        $this->assertArrayHasKey('accounts', $log[0]['queryParams']);
        $this->assertSame(self::TEST_ACCOUNT_ID, $log[0]['queryParams']['accounts']);
    }

    #[Test]
    public function queryPreservesCallerQueryParams(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new AnalyticsApi($mock))->query([
            'dimensions' => 'video',
            'from'       => '-30d',
            'to'         => 'now',
            'limit'      => 50,
        ]);

        $this->assertSame('video', $log[0]['queryParams']['dimensions']);
        $this->assertSame('-30d', $log[0]['queryParams']['from']);
        $this->assertSame(50, $log[0]['queryParams']['limit']);
    }

    #[Test]
    public function queryMissingDimensionsThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new AnalyticsApi($mock))->query([]);
    }

    #[Test]
    public function dimensionsMakesGetToDimensionsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new AnalyticsApi($mock))->dimensions();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame('https://analytics.api.brightcove.com/v1/dimensions', $log[0]['url']);
    }

    #[Test]
    public function dimensionsIncludesAccountIdParam(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new AnalyticsApi($mock))->dimensions();

        $this->assertSame(self::TEST_ACCOUNT_ID, $log[0]['queryParams']['accounts']);
    }
}
