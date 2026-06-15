<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove CMS API /subscriptions resource (webhook notifications).
 *
 * @see https://apis.support.brightcove.com/cms/references/reference.html#tag/Notifications
 */
final class SubscriptionsApi
{
    private const BASE = 'https://cms.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    /**
     * @param array<string, mixed> $options
     */
    public function list(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/subscriptions', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function get(string $subscriptionId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['subscription_id' => $subscriptionId],
            ['subscription_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/subscriptions/{$subscriptionId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a webhook subscription.
     *
     * @param array<string, mixed> $params  endpoint (required), events (required, array)
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'endpoint' => ['required' => true],
            'events'   => ['required' => true, 'type' => 'array'],
        ]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/subscriptions', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    public function delete(string $subscriptionId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['subscription_id' => $subscriptionId],
            ['subscription_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/subscriptions/{$subscriptionId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function url(string $path, array $options = []): string
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        return self::BASE . "/{$accountId}" . $path;
    }
}
