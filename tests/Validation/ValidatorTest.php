<?php

declare(strict_types=1);

namespace Brightcove\Tests\Validation;

use Brightcove\Exceptions\ValidationException;
use Brightcove\Tests\ApiTestCase;
use Brightcove\Validation\Validator;
use PHPUnit\Framework\Attributes\Test;

final class ValidatorTest extends ApiTestCase
{
    // -------------------------------------------------------------------------
    // Required fields
    // -------------------------------------------------------------------------

    #[Test]
    public function missingRequiredFieldThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('name');

        Validator::validate([], ['name' => ['required' => true]]);
    }

    #[Test]
    public function multipleMissingRequiredFieldsListedInMessage(): void
    {
        $this->expectException(ValidationException::class);

        try {
            Validator::validate([], [
                'name'    => ['required' => true],
                'profile' => ['required' => true],
            ]);
        } catch (ValidationException $e) {
            $this->assertStringContainsString('name', $e->getMessage());
            $this->assertStringContainsString('profile', $e->getMessage());
            throw $e;
        }
    }

    #[Test]
    public function nullValueTreatedAsMissingForRequiredField(): void
    {
        $this->expectException(ValidationException::class);

        Validator::validate(['name' => null], ['name' => ['required' => true]]);
    }

    #[Test]
    public function emptyStringTreatedAsMissingForRequiredField(): void
    {
        $this->expectException(ValidationException::class);

        Validator::validate(['name' => ''], ['name' => ['required' => true]]);
    }

    #[Test]
    public function emptyArrayTreatedAsMissingForRequiredField(): void
    {
        $this->expectException(ValidationException::class);

        Validator::validate(['events' => []], ['events' => ['required' => true]]);
    }

    #[Test]
    public function presentRequiredFieldPassesValidation(): void
    {
        $this->expectNotToPerformAssertions();

        Validator::validate(['name' => 'My Video'], ['name' => ['required' => true]]);
    }

    // -------------------------------------------------------------------------
    // Type validation
    // -------------------------------------------------------------------------

    #[Test]
    public function nonListArrayFailsArrayTypeCheck(): void
    {
        $this->expectException(ValidationException::class);

        // Assoc array is not a list
        Validator::validate(['tags' => ['key' => 'val']], ['tags' => ['type' => 'array']]);
    }

    #[Test]
    public function listArrayPassesArrayTypeCheck(): void
    {
        $this->expectNotToPerformAssertions();

        Validator::validate(['tags' => ['sports', 'news']], ['tags' => ['type' => 'array']]);
    }

    #[Test]
    public function listArrayFailsMapTypeCheck(): void
    {
        $this->expectException(ValidationException::class);

        Validator::validate(['geo' => ['value1', 'value2']], ['geo' => ['type' => 'map']]);
    }

    #[Test]
    public function assocArrayPassesMapTypeCheck(): void
    {
        $this->expectNotToPerformAssertions();

        Validator::validate(['geo' => ['countries' => ['us', 'ca']]], ['geo' => ['type' => 'map']]);
    }

    #[Test]
    public function nonBoolValueFailsBoolTypeCheck(): void
    {
        $this->expectException(ValidationException::class);

        Validator::validate(['favorite' => 1], ['favorite' => ['type' => 'bool']]);
    }

    #[Test]
    public function boolValuePassesBoolTypeCheck(): void
    {
        $this->expectNotToPerformAssertions();

        Validator::validate(['favorite' => true], ['favorite' => ['type' => 'bool']]);
    }

    // -------------------------------------------------------------------------
    // Allowed values
    // -------------------------------------------------------------------------

    #[Test]
    public function valueNotInAllowedListThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);

        Validator::validate(
            ['state' => 'PENDING'],
            ['state' => ['allowed' => ['ACTIVE', 'INACTIVE']]]
        );
    }

    #[Test]
    public function valueInAllowedListPassesValidation(): void
    {
        $this->expectNotToPerformAssertions();

        Validator::validate(
            ['state' => 'ACTIVE'],
            ['state' => ['allowed' => ['ACTIVE', 'INACTIVE']]]
        );
    }

    // -------------------------------------------------------------------------
    // getValidationErrors()
    // -------------------------------------------------------------------------

    #[Test]
    public function validationExceptionExposesFieldErrors(): void
    {
        try {
            Validator::validate(
                ['tags' => 'not-an-array'],
                ['tags' => ['type' => 'array']],
            );
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getValidationErrors();
            $this->assertArrayHasKey('tags', $errors);
            $this->assertNotEmpty($errors['tags']);
        }
    }

    // -------------------------------------------------------------------------
    // Unknown fields
    // -------------------------------------------------------------------------

    #[Test]
    public function unknownParamWithNoRuleIsIgnored(): void
    {
        $this->expectNotToPerformAssertions();

        Validator::validate(
            ['name' => 'Test', 'unknown_field' => 'value'],
            ['name' => ['required' => true]],
        );
    }
}
