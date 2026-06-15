<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;

/**
 * Wraps the Brightcove CMS API /video_fields resource (custom field definitions).
 *
 * @see https://apis.support.brightcove.com/cms/references/reference.html#tag/Custom-Fields
 */
final class CustomFieldsApi
{
    private const BASE = 'https://cms.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    /**
     * Retrieve all custom field definitions for the account.
     *
     * @param array<string, mixed> $options
     */
    public function list(array $options = []): ApiResponse
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;

        return $this->client->request(
            method:      'GET',
            url:         self::BASE . "/{$accountId}/video_fields",
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }
}
