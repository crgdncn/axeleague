<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\LoginRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for LoginRequest validator
 */
class LoginRequestTest extends TestCase
{
    private LoginRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new LoginRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidCredentials(): void
    {
        // Arrange
        $data = [
            'email' => 'user@example.com',
            'password' => 'secret123',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('user@example.com', $result['email']);
        $this->assertEquals('secret123', $result['password']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'email' => '  user@example.com  ',
            'password' => 'secret123',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('user@example.com', $result['email']);
    }

    // ========== Email Validation ==========

    public function testValidateFailsWithMissingEmail(): void
    {
        // Arrange
        $data = [
            'password' => 'secret123',
        ];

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
            'password' => 'secret123',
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
            'password' => 'secret123',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Please provide a valid email address');

        // Act
        $this->validator->validate($data);
    }

    // ========== Password Validation ==========

    public function testValidateFailsWithMissingPassword(): void
    {
        // Arrange
        $data = [
            'email' => 'user@example.com',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Password is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyPassword(): void
    {
        // Arrange
        $data = [
            'email' => 'user@example.com',
            'password' => '',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Password cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'email' => 'invalid-email',
            'password' => '',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('email', $errors);
            $this->assertArrayHasKey('password', $errors);
        }
    }
}
