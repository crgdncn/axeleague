<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateBlackoutDateRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateBlackoutDateRequest validator
 */
class UpdateBlackoutDateRequestTest extends TestCase
{
    private UpdateBlackoutDateRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateBlackoutDateRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithAllFields(): void
    {
        // Arrange
        $data = [
            'name' => 'Updated Break',
            'description' => 'Updated description',
            'start_date' => '2024-12-25',
            'end_date' => '2024-12-27',
            'is_active' => false,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Updated Break', $result['name']);
        $this->assertFalse($result['is_active']);
    }

    public function testValidateSuccessWithNoFields(): void
    {
        // Arrange
        $data = [];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEmpty($result);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'name' => '  Updated Break  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Updated Break', $result['name']);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'name' => 'AB',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Name must be at least 3 characters');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNameTooLong(): void
    {
        // Arrange
        $data = [
            'name' => str_repeat('A', 101),
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Name cannot exceed 100 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Description Validation ==========

    public function testValidateFailsWithDescriptionTooLong(): void
    {
        // Arrange
        $data = [
            'description' => str_repeat('A', 501),
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Description cannot exceed 500 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Date Validation ==========

    public function testValidateFailsWithInvalidStartDateFormat(): void
    {
        // Arrange
        $data = [
            'start_date' => '24/12/2024',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid start date format (use YYYY-MM-DD)');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidEndDateFormat(): void
    {
        // Arrange
        $data = [
            'end_date' => '26/12/2024',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid end date format (use YYYY-MM-DD)');

        // Act
        $this->validator->validate($data);
    }

    // ========== Is Active Validation ==========

    public function testValidateFailsWithInvalidIsActive(): void
    {
        // Arrange
        $data = [
            'is_active' => 'not-a-boolean',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Active flag must be true or false');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'name' => 'AB',
            'start_date' => 'invalid-date',
            'end_date' => 'invalid-date',
            'is_active' => 'not-a-boolean',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('name', $errors);
            $this->assertArrayHasKey('start_date', $errors);
            $this->assertArrayHasKey('end_date', $errors);
            $this->assertArrayHasKey('is_active', $errors);
        }
    }
}
