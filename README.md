# brightcove-api-php

A modern PHP wrapper for the Brightcove **CMS**, **Analytics**, **Dynamic Ingest**, **Playback**, **Players**, **In-Page Experiences**, and **Live** APIs.

A single `BrightcoveClient` handles OAuth automatically (token fetch, caching, and refresh) and exposes each API as a typed property. Requires **PHP 8.3.36, 8.4.27 or 8.5.12 or newer** (the first releases of each branch with the fix for CVE-2026-109618 and CVE-2026-109619; PHP 8.1 and 8.2 are not supported).

## Installation

This package is published as `brightcove/brightcove-api-php` on Brightcove's internal GitHub. Add it as a VCS repository in your `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/brightcove/brightcove-api-php.git"
        }
    ],
    "require": {
        "brightcove/brightcove-api-php": "^1.0"
    }
}
```

```bash
composer require brightcove/brightcove-api-php
```

## Quick start

```php
use Brightcove\BrightcoveClient;

$bc = new BrightcoveClient(
    accountId:    '1234567890',
    clientId:     'your-client-id',
    clientSecret: 'your-client-secret',
);

// List 10 videos
$response = $bc->cms->videos->list(['limit' => 10]);
foreach ($response->data as $video) {
    echo $video['name'], PHP_EOL;
}
```

You need an API client ID and secret with the appropriate permissions. Create one in **Studio → Admin → API Authentication**, or via the OAuth API.

## API surface

Each property on the client maps to a Brightcove API:

| Property              | API                        | Example call                                              |
| --------------------- | -------------------------- | --------------------------------------------------------- |
| `$bc->cms`            | CMS                        | `$bc->cms->videos->get('123')`                            |
| `$bc->analytics`      | Analytics                  | `$bc->analytics->query([...])`                            |
| `$bc->ingest`         | Dynamic Ingest             | `$bc->ingest->ingest('123', [...])`                       |
| `$bc->playback`       | Playback (CDN-delivered)   | `$bc->playback->getVideo('123')`                          |
| `$bc->players`        | Players                    | `$bc->players->list()`                                    |
| `$bc->experiences`    | Classic In-Page Experiences | `$bc->experiences->list()`                              |
| `$bc->sites`          | Gallery Sites / builder embeds | `$bc->sites->urls('site-id')`                         |
| `$bc->live`           | Live                       | `$bc->live->createJob([...])`                             |

The CMS API is further grouped into `videos`, `playlists`, `folders`, `subscriptions`, and `customFields` (e.g. `$bc->cms->playlists->list()`).

### CMS — videos

```php
$bc->cms->videos->list(['limit' => 20, 'q' => 'tags:premium']);
$bc->cms->videos->listAll(['q' => 'state:ACTIVE']); // auto-paginates
$bc->cms->videos->count(['q' => 'tags:premium']);
$bc->cms->videos->get('123', ['withSources' => true]);
$bc->cms->videos->create(['name' => 'My Video']);
$bc->cms->videos->update('123', ['description' => 'Updated']);
$bc->cms->videos->delete('123');
$bc->cms->videos->sources('123');
$bc->cms->videos->images('123');
```

### CMS — folders

```php
$bc->cms->folders->list();
$bc->cms->folders->get('folder-id');
$bc->cms->folders->create(['name' => 'My Folder']);
$bc->cms->folders->update('folder-id', ['name' => 'Renamed']);

// Videos in a folder: the SECOND argument is query params (limit, offset, q,
// sort, …); request options go in the THIRD argument.
$bc->cms->folders->listVideos('folder-id', ['limit' => 20, 'sort' => '-created_at']);
$bc->cms->folders->listVideos('folder-id', ['limit' => 20], ['account' => 'partner', 'timeout' => 30]);
```

> **Changed in 1.0:** `FoldersApi::listVideos()` used to take request options
> as its second argument. Options now go in the third argument; anything passed
> second is sent to the CMS API as a query parameter. Move `account`, `cache`
> and `timeout` from the second argument to the third.

### Analytics

```php
$bc->analytics->query([
    'dimensions' => 'video',
    'from'       => '-30d',
    'metrics'    => 'video_view,play_request',
]);
```

### Dynamic Ingest

```php
$bc->ingest->ingest('123', [
    'profile' => 'multi-platform-standard-static',
    'master'  => ['url' => 'https://example.com/video.mp4'],
]);
$bc->ingest->getJob('123', 'job-id');
```

### Playback

```php
$bc->playback->getVideo('123');
$bc->playback->getVideoByReferenceId('my-ref');
$bc->playback->searchVideos(['q' => 'tags:featured']);
```

### Gallery Sites (portals and builder embeds)

`$bc->sites` wraps the Gallery sites API. Builder embeds (the modern `*_ipx`
templates) are Gallery sites, so resolve their public embed URL with `urls()`:

```php
$sites = $bc->sites->list()->data['items'];

// The first URL is the default builder-embed URL; custom domains follow.
$urls = $bc->sites->urls('site-id', ['onlyActive' => true])->data;
$embedUrl = $urls[0] ?? null;

$bc->sites->publish('site-id');
$bc->sites->unpublish('site-id');
```

Classic In-Page Experiences remain under `$bc->experiences`; the two products
issue different records and must not be mixed.

## Working with responses

Every call returns an immutable `Brightcove\Http\ApiResponse`:

```php
$response = $bc->cms->videos->get('123');

$response->data;          // decoded JSON body (array or scalar)
$response->statusCode;    // e.g. 200
$response->requestUrl;    // the URL that was called
$response->requestMethod; // 'GET', 'POST', …
$response->cached;        // true if served from the response cache
```

## Per-call options

Most methods accept an `$options` array as their final argument:

| Option     | Type   | Description                                                        |
| ---------- | ------ | ------------------------------------------------------------------ |
| `account`  | string | Target a named account other than the default (see below).         |
| `timeout`  | int    | Per-request timeout in seconds, overriding the client default.     |
| `cache`    | bool   | Toggle the response cache for this GET (when a cache is configured).|

```php
$bc->cms->videos->get('123', ['account' => 'partner', 'timeout' => 30]);
```

Methods that take query params (every `list`-style method, including
`$bc->cms->folders->listVideos()`) accept them **before** `$options`, which
always stays last:

```php
$bc->cms->folders->listVideos('folder-id', ['limit' => 20], ['account' => 'partner']);
//                                       ^ query params      ^ request options
```

## Client options

The constructor takes an `$options` array:

```php
$bc = new BrightcoveClient(
    accountId:    '1234567890',
    clientId:     'your-client-id',
    clientSecret: 'your-client-secret',
    options: [
        'retry'             => true,         // retry transient failures
        'timeout'           => 30,           // default request timeout (seconds)
        'cache'             => $psr16Cache,  // PSR-16 cache for GET responses
        'tokenCache'        => $psr16Cache,  // PSR-16 cache to persist OAuth tokens
        'playbackPolicyKey' => 'BCpkAD…',    // default Playback API policy key
    ],
);
```

Both `cache` and `tokenCache` accept any [PSR-16](https://www.php-fig.org/psr/psr-16/) `CacheInterface`. `cache` stores HTTP GET responses; `tokenCache` persists OAuth access tokens across PHP requests so you don't re-authenticate on every run. They may be the same instance or distinct.

## Multiple accounts

Register additional credentials and target them per call with the `account` option:

```php
$bc->addAccount(
    name:         'partner',
    accountId:    '9999999999',
    clientId:     'partner-client-id',
    clientSecret: 'partner-client-secret',
);

$bc->cms->videos->list([], ['account' => 'partner']);
```

## Access tokens

When another tool needs a token obtained by this library:

```php
$token    = $bc->getAccessToken();          // valid (auto-refreshed) bearer token
$lifetime = $bc->getAccessTokenLifetime();  // seconds until it expires
```

## Error handling

All errors extend `Brightcove\Exceptions\BrightcoveException`:

| Exception                     | Raised when                              |
| ----------------------------- | ---------------------------------------- |
| `AuthenticationException`     | OAuth credentials are invalid/rejected.  |
| `ResourceNotFoundException`   | The requested resource doesn't exist.    |
| `RateLimitException`          | The API rate limit was exceeded.         |
| `ValidationException`         | Request parameters failed validation.    |
| `ConnectionException`         | The request couldn't reach the API.      |

```php
use Brightcove\Exceptions\BrightcoveException;
use Brightcove\Exceptions\ValidationException;

try {
    $bc->cms->videos->create(['name' => '']);
} catch (ValidationException $e) {
    foreach ($e->getValidationErrors() as $field => $messages) {
        // ['name' => ['Name is required']]
    }
} catch (BrightcoveException $e) {
    error_log($e->getMessage());
}
```

## Testing

```bash
composer install
vendor/bin/phpunit
```

## License

ISC
