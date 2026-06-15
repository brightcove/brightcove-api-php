<?php

declare(strict_types=1);

namespace Brightcove\Exceptions;

/**
 * Thrown when a Brightcove API call targets a resource that doesn't exist.
 *
 * Mapped from the API error codes RESOURCE_NOT_FOUND and NOT_FOUND. Useful
 * for delete-and-check flows: catch this specifically to handle "the remote
 * thinks it's already gone" without absorbing other API failures.
 */
final class ResourceNotFoundException extends BrightcoveException {}
