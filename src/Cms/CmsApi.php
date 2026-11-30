<?php

declare(strict_types=1);

namespace Brightcove\Cms;

use Brightcove\Http\ApiClientInterface;

/**
 * Facade that groups all CMS API resource classes under one namespace.
 *
 * Access via BrightcoveClient:
 *   $bc->cms->videos->list();
 *   $bc->cms->playlists->get('playlist-id');
 *   $bc->cms->folders->listVideos('folder-id');
 *   $bc->cms->subscriptions->create([...]);
 *   $bc->cms->customFields->list();
 */
final class CmsApi
{
    public readonly VideosApi $videos;
    public readonly PlaylistsApi $playlists;
    public readonly FoldersApi $folders;
    public readonly SubscriptionsApi $subscriptions;
    public readonly CustomFieldsApi $customFields;
    public readonly LabelsApi $labels;

    public function __construct(ApiClientInterface $client)
    {
        $this->videos        = new VideosApi($client);
        $this->playlists     = new PlaylistsApi($client);
        $this->folders       = new FoldersApi($client);
        $this->subscriptions = new SubscriptionsApi($client);
        $this->customFields  = new CustomFieldsApi($client);
        $this->labels        = new LabelsApi($client);
    }
}
