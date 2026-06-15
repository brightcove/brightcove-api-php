<?php

declare(strict_types=1);

namespace Brightcove\Experiences;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Experiences (Gallery) API.
 *
 * The Experiences API manages Gallery sites: standalone-page experiences,
 * single-video pages, and event/portal microsites.  Authentication is
 * standard OAuth Bearer (same credentials as CMS).
 *
 * Resource model:
 *   - Experience: a published or draft site
 *   - Template:   a reusable layout/theme that experiences can be cloned from
 *   - Published vs draft: editing changes a draft; publishing promotes it
 *
 * @see https://apis.support.brightcove.com/experiences/references/reference.html
 */
final class ExperiencesApi
{
    private const BASE = 'https://experiences.api.brightcove.com/v1/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Experiences
    // -------------------------------------------------------------------------

    /**
     * List all experiences for the account.
     *
     * Common params: q, limit, offset, sort.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function list(array $params = [], array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/experiences', $options),
            queryParams: $params,
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a single experience by ID.
     *
     * @param array<string, mixed> $options
     */
    public function get(string $experienceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['experience_id' => $experienceId],
            ['experience_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/experiences/{$experienceId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a new experience.
     *
     * Required:
     *   - name      string  Display name
     *   - template  string  Template ID (or name) the experience derives from
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, [
            'name'     => ['required' => true],
            'template' => ['required' => true],
        ]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/experiences', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update an existing experience (partial update — only supplied keys change).
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function update(string $experienceId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(
            ['experience_id' => $experienceId],
            ['experience_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/experiences/{$experienceId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Delete an experience.
     *
     * @param array<string, mixed> $options
     */
    public function delete(string $experienceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['experience_id' => $experienceId],
            ['experience_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/experiences/{$experienceId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Publish an experience — promotes the current draft to the live site.
     *
     * @param array<string, mixed> $options
     */
    public function publish(string $experienceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['experience_id' => $experienceId],
            ['experience_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/experiences/{$experienceId}/publish", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve the published version of an experience.
     *
     * @param array<string, mixed> $options
     */
    public function getPublished(string $experienceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['experience_id' => $experienceId],
            ['experience_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/experiences/{$experienceId}/published", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Restore an archived/deleted experience.
     *
     * @param array<string, mixed> $options
     */
    public function restore(string $experienceId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['experience_id' => $experienceId],
            ['experience_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/experiences/{$experienceId}/restore", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Templates
    // -------------------------------------------------------------------------

    /**
     * List all templates available to the account.
     *
     * @param array<string, mixed> $options
     */
    public function listTemplates(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/templates', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a single template.
     *
     * @param array<string, mixed> $options
     */
    public function getTemplate(string $templateId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['template_id' => $templateId],
            ['template_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/templates/{$templateId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $options
     */
    private function url(string $path, array $options = []): string
    {
        $accountId = $this->client->getAccount($options['account'] ?? null)->accountId;
        return self::BASE . "/{$accountId}" . $path;
    }
}
