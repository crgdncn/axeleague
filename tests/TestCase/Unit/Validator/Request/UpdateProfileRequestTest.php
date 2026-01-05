<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateProfileRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateProfileRequest validator
 */
class UpdateProfileRequestTest extends TestCase
{
    private UpdateProfileRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateProfileRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidName(): void
    {
        // Arrange
        $data = [
            'name' => 'John Doe',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('John Doe', $result['name']);
    }

    public function testValidateSuccessWithoutName(): void
    {
        // Arrange
        $data = [];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertArrayNotHasKey('name', $result);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'name' => '  John Doe  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('John Doe', $result['name']);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'name' => 'A',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Name must be at least 2 characters');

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

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'name' => 'A',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('name', $errors);
        }
    }
}
