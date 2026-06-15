<?php

declare(strict_types=1);

namespace Brightcove\Tests\Cms;

use Brightcove\Cms\SubscriptionsApi;
use Brightcove\Exceptions\ValidationException;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class SubscriptionsApiTest extends ApiTestCase
{
    private function cmsBase(): string
    {
        return 'https://cms.api.brightcove.com/v1/accounts/' . self::TEST_ACCOUNT_ID;
    }

    #[Test]
    public function listMakesGetToSubscriptionsEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient([]);
        (new SubscriptionsApi($mock))->list();

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/subscriptions', $log[0]['url']);
    }

    #[Test]
    public function getMakesGetToSubscriptionEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'sub1']);
        (new SubscriptionsApi($mock))->get('sub1');

        $this->assertSame('GET', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/subscriptions/sub1', $log[0]['url']);
    }

    #[Test]
    public function getMissingIdThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new SubscriptionsApi($mock))->get('');
    }

    #[Test]
    public function createMakesPostWithEndpointAndEvents(): void
    {
        [$mock, $log] = $this->mockApiClient(['id' => 'sub-new']);
        (new SubscriptionsApi($mock))->create([
            'endpoint' => 'https://my-server.com/hook',
            'events'   => ['video-change'],
        ]);

        $this->assertSame('POST', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/subscriptions', $log[0]['url']);
        $this->assertSame('https://my-server.com/hook', $log[0]['body']['endpoint']);
    }

    #[Test]
    public function createMissingEndpointThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new SubscriptionsApi($mock))->create(['events' => ['video-change']]);
    }

    #[Test]
    public function createMissingEventsThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new SubscriptionsApi($mock))->create(['endpoint' => 'https://my-server.com/hook']);
    }

    #[Test]
    public function createEventsNotArrayThrowsValidationException(): void
    {
        [$mock] = $this->mockApiClient();

        $this->expectException(ValidationException::class);

        (new SubscriptionsApi($mock))->create([
            'endpoint' => 'https://my-server.com/hook',
            'events'   => 'video-change',
        ]);
    }

    #[Test]
    public function deleteMakesDeleteToSubscriptionEndpoint(): void
    {
        [$mock, $log] = $this->mockApiClient(null, 204);
        (new SubscriptionsApi($mock))->delete('sub1');

        $this->assertSame('DELETE', $log[0]['method']);
        $this->assertSame($this->cmsBase() . '/subscriptions/sub1', $log[0]['url']);
    }
}
