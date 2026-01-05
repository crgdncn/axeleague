<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateEmailRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateEmailRequest validator
 */
class UpdateEmailRequestTest extends TestCase
{
    private UpdateEmailRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateEmailRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidEmail(): void
    {
        // Arrange
        $data = [
            'email' => 'newemail@example.com',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('newemail@example.com', $result['email']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'email' => '  newemail@example.com  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('newemail@example.com', $result['email']);
    }

    // ========== Email Validation ==========

    public function testValidateFailsWithMissingEmail(): void
    {
        // Arrange
        $data = [];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyEmail(): void
    {
        // Arrange
        $data = [
            'email' => '',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidEmail(): void
    {
        // Arrange
        $data = [
            'email' => 'not-an-email',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Please provide a valid email address');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmailTooLong(): void
    {
        // Arrange
        $data = [
            'email' => str_repeat('a', 250) . '@example.com', // 262 characters
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email cannot exceed 255 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'email' => 'invalid-email',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('email', $errors);
        }
    }
}
