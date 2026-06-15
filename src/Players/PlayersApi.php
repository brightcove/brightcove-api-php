<?php

declare(strict_types=1);

namespace Brightcove\Players;

use Brightcove\Http\ApiClientInterface;
use Brightcove\Http\ApiResponse;
use Brightcove\Validation\Validator;

/**
 * Wraps the Brightcove Player Management API v2.
 *
 * Concepts:
 *   - Player: a top-level player instance owned by an account
 *   - Configuration: the player's settings, plugins, styles, etc.
 *   - Embed (child player): an instance derived from a parent player that
 *     can override a subset of the parent's properties
 *   - Publishing: separates preview from production; publishing a parent also
 *     republishes its embeds, while publishing an embed only updates that one
 *
 * Rate limits (HTTP 429 on exceed):
 *   - Publish/Create: 60 req/min
 *   - GET:            600 req/min
 *   - Write:          300 req/min
 *
 * @see https://apis.support.brightcove.com/player-management/references/reference.html
 */
final class PlayersApi
{
    private const BASE = 'https://players.api.brightcove.com/v2/accounts';

    public function __construct(private readonly ApiClientInterface $client) {}

    // -------------------------------------------------------------------------
    // Players
    // -------------------------------------------------------------------------

    /**
     * List all players for the account.
     *
     * @param array<string, mixed> $options
     */
    public function list(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/players', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a single player by ID.
     *
     * @param array<string, mixed> $options
     */
    public function get(string $playerId, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/players/{$playerId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a new player.
     *
     * Common params:
     *   - name         string  Required.  Display name.
     *   - description  string  Optional.
     *   - configuration array  Player configuration object (plugins, styles, …)
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function create(array $params, array $options = []): ApiResponse
    {
        Validator::validate($params, ['name' => ['required' => true]]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url('/players', $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update a player's top-level metadata (name, description).
     *
     * To update the player's *configuration* (plugins, styles, etc.),
     * use updateConfiguration().
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function update(string $playerId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/players/{$playerId}", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Delete a player.
     *
     * @param array<string, mixed> $options
     */
    public function delete(string $playerId, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/players/{$playerId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Publish a player — promotes the preview build to production and triggers
     * republishing of every embed (child player) derived from it.
     *
     * @param array<string, mixed> $options
     */
    public function publish(string $playerId, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/players/{$playerId}/publish", $options),
            body:        $options['comment'] ?? null,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Configuration
    // -------------------------------------------------------------------------

    /**
     * Get a player's configuration document.
     *
     * @param array<string, mixed> $options
     *   - branch: 'master' (preview) or 'production'.  Defaults to 'master'.
     */
    public function getConfiguration(string $playerId, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        $branch = $options['branch'] ?? 'master';

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/players/{$playerId}/configuration/{$branch}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update a player's configuration (plugins, styles, sources, etc.).
     *
     * The body is a partial configuration object — keys not present remain unchanged.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function updateConfiguration(string $playerId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/players/{$playerId}/configuration", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Embeds (child players)
    // -------------------------------------------------------------------------

    /**
     * List all embeds (child players) of a parent player.
     *
     * @param array<string, mixed> $options
     */
    public function listEmbeds(string $playerId, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/players/{$playerId}/embeds", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a single embed (child player) by ID.
     *
     * @param array<string, mixed> $options
     */
    public function getEmbed(string $playerId, string $embedId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['player_id' => $playerId, 'embed_id' => $embedId],
            ['player_id' => ['required' => true], 'embed_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/players/{$playerId}/embeds/{$embedId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Create a new embed (child player) under a parent.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function createEmbed(string $playerId, array $params, array $options = []): ApiResponse
    {
        Validator::validate(['player_id' => $playerId], ['player_id' => ['required' => true]]);

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/players/{$playerId}/embeds", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Update an embed's configuration overrides.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     */
    public function updateEmbedConfiguration(
        string $playerId,
        string $embedId,
        array $params,
        array $options = [],
    ): ApiResponse {
        Validator::validate(
            ['player_id' => $playerId, 'embed_id' => $embedId],
            ['player_id' => ['required' => true], 'embed_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'PATCH',
            url:         $this->url("/players/{$playerId}/embeds/{$embedId}/configuration", $options),
            body:        $params,
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Publish an embed (child player) — pushes its preview overrides to production.
     *
     * @param array<string, mixed> $options
     */
    public function publishEmbed(string $playerId, string $embedId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['player_id' => $playerId, 'embed_id' => $embedId],
            ['player_id' => ['required' => true], 'embed_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'POST',
            url:         $this->url("/players/{$playerId}/embeds/{$embedId}/publish", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Delete an embed (child player).
     *
     * @param array<string, mixed> $options
     */
    public function deleteEmbed(string $playerId, string $embedId, array $options = []): ApiResponse
    {
        Validator::validate(
            ['player_id' => $playerId, 'embed_id' => $embedId],
            ['player_id' => ['required' => true], 'embed_id' => ['required' => true]],
        );

        return $this->client->request(
            method:      'DELETE',
            url:         $this->url("/players/{$playerId}/embeds/{$embedId}", $options),
            accountName: $options['account'] ?? null,
            useCache:    false,
            timeout:     $options['timeout'] ?? null,
        );
    }

    // -------------------------------------------------------------------------
    // Plugins
    // -------------------------------------------------------------------------

    /**
     * List all plugins available to the account.
     *
     * @param array<string, mixed> $options
     */
    public function listPlugins(array $options = []): ApiResponse
    {
        return $this->client->request(
            method:      'GET',
            url:         $this->url('/plugins', $options),
            accountName: $options['account'] ?? null,
            useCache:    $options['cache'] ?? true,
            timeout:     $options['timeout'] ?? null,
        );
    }

    /**
     * Retrieve a specific plugin by name.
     *
     * @param array<string, mixed> $options
     */
    public function getPlugin(string $pluginName, array $options = []): ApiResponse
    {
        Validator::validate(['plugin_name' => $pluginName], ['plugin_name' => ['required' => true]]);

        return $this->client->request(
            method:      'GET',
            url:         $this->url("/plugins/{$pluginName}", $options),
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
