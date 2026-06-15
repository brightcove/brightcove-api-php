<?php

declare(strict_types=1);

namespace Brightcove\Tests\Exceptions;

use Brightcove\Exceptions\BrightcoveException;
use Brightcove\Exceptions\ResourceNotFoundException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BrightcoveExceptionTest extends TestCase
{
    #[Test]
    public function fromApiErrorPascalCasesErrorCodeIntoMessage(): void
    {
        $e = BrightcoveException::fromApiError('VALIDATION_ERROR', 'name is required');

        $this->assertSame('[ValidationError] name is required', $e->getMessage());
    }

    #[Test]
    public function resourceNotFoundCodeIsDispatchedToTypedSubclass(): void
    {
        $e = BrightcoveException::fromApiError('RESOURCE_NOT_FOUND', 'video gone');

        $this->assertInstanceOf(ResourceNotFoundException::class, $e);
        $this->assertSame('[ResourceNotFound] video gone', $e->getMessage());
    }

    #[Test]
    public function notFoundCodeIsDispatchedToTypedSubclass(): void
    {
        $e = BrightcoveException::fromApiError('NOT_FOUND', 'gone');

        $this->assertInstanceOf(ResourceNotFoundException::class, $e);
    }

    #[Test]
    public function genericErrorReturnsBaseException(): void
    {
        $e = BrightcoveException::fromApiError('FORBIDDEN', 'no access');

        $this->assertInstanceOf(BrightcoveException::class, $e);
        $this->assertNotInstanceOf(ResourceNotFoundException::class, $e);
    }
}
