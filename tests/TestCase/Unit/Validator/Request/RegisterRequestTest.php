<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\RegisterRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for RegisterRequest validator
 */
class RegisterRequestTest extends TestCase
{
    private RegisterRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new RegisterRequest();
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
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'name' => 'John Doe',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('newuser@example.com', $result['email']);
        $this->assertEquals('password123', $result['password']);
        $this->assertEquals('John Doe', $result['name']);
    }

    public function testValidateSuccessWithoutOptionalName(): void
    {
        // Arrange
        $data = [
            'email' => 'newuser@example.com',
            'password' => 'password123',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('newuser@example.com', $result['email']);
        $this->assertEquals('password123', $result['password']);
        $this->assertArrayNotHasKey('name', $result);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'email' => '  newuser@example.com  ',
            'password' => 'password123',
            'name' => '  John Doe  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('newuser@example.com', $result['email']);
        $this->assertEquals('John Doe', $result['name']);
    }

    // ========== Email Validation ==========

    public function testValidateFailsWithMissingEmail(): void
    {
        // Arrange
        $data = [
            'password' => 'password123',
            'name' => 'John Doe',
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
            'password' => 'password123',
            'name' => 'John Doe',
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
            'password' => 'password123',
            'name' => 'John Doe',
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
            'password' => 'password123',
            'name' => 'John Doe',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email cannot exceed 255 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Password Validation ==========

    public function testValidateFailsWithMissingPassword(): void
    {
        // Arrange
        $data = [
            'email' => 'newuser@example.com',
            'name' => 'John Doe',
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
            'email' => 'newuser@example.com',
            'password' => '',
            'name' => 'John Doe',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Password cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithPasswordTooShort(): void
    {
        // Arrange
        $data = [
            'email' => 'newuser@example.com',
            'password' => 'short',
            'name' => 'John Doe',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Password must be at least 8 characters');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithPasswordTooLong(): void
    {
        // Arrange
        $data = [
            'email' => 'newuser@example.com',
            'password' => str_repeat('a', 256),
            'name' => 'John Doe',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Password cannot exceed 255 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'email' => 'newuser@example.com',
            'password' => 'password123',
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
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'name' => str_repeat('A', 101),
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Name cannot exceed 100 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'email' => 'invalid-email',
            'password' => 'short',
            'name' => 'A',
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
            $this->assertArrayHasKey('name', $errors);
        }
    }
}
