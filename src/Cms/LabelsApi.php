<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove CMS API /labels resource.
 *
 * Labels are hierarchical, slash-delimited paths (e.g. "/Sports/Football")
 * used to organise and filter videos. Mutations address a label by its full
 * path via the /labels/by_path/{path} sub-resource.
 *
 * @see https://apis.support.brightcove.com/cms/references/reference.html#tag/Labels
 */
final class LabelsApi
{
    private const BASE = 'https://cms.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    /**
     * List all labels for the account. ApiResponse::data is { "labels": [ ... ] }.
     *
     * @param array<string, mixed> $options
     */
    public function list(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/labels', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a label. `$params` must include `path` — the full label path,
     * e.g. ["path" => "/Sports/Football"].
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, ['path' => ['required' => true]]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/labels', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Rename a label addressed by its full path. `$params` must include
     * `new_label` — the new name for the final path segment.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function update(string $path, array $params, array $options = []): ApiResponse
    {
        Validator::validate(
            array_merge($params, ['path' => $path]),
            ['path' => ['required' => true], 'new_label' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PATCH',
            url:         $this->byPathUrl($path, $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Delete a label (and its descendants) addressed by its full path.
     *
     * @param array<string, mixed> $options
     */
    public function delete(string $path, array $options = []): ApiResponse
    {
        Validator::validate(['path' => $path], ['path' => ['required' => true]]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->byPathUrl($path, $options),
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

    /**
     * Build a /labels/by_path/{path} URL.
     *
     * The CMS API expects the label path itself after /labels/by_path, leading
     * slash included, so the URL contains "by_path//Sports/Football/". Drop the
     * leading slash and PATCH/DELETE answer NOT_FOUND for labels created
     * through the API, even though GET /labels lists them. Each segment is
     * encoded individually so the hierarchy slashes stay literal.
     */
    private function byPathUrl(string $path, array $options = []): string
    {
        $segments = array_map('rawurlencode', explode('/', $path));
        return $this->url('/labels/by_path/' . implode('/', $segments), $options);
    }
}
