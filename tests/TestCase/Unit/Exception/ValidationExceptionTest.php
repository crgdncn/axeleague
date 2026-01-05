<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Exception;

use App\Exception\ValidationException;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for ValidationException
 */
class ValidationExceptionTest extends TestCase
{
    public function testConstructorWithArrayErrors(): void
    {
        // Arrange
        $errors = [
            'email' => ['Email is required', 'Email must be valid'],
            'name' => ['Name is required'],
        ];

        // Act
        $exception = new ValidationException($errors);

        // Assert
        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertEquals('Email is required', $exception->getMessage());
        $this->assertEquals($errors, $exception->getErrors());
    }

    public function testConstructorWithSingleArrayError(): void
    {
        // Arrange
        $errors = [
            'password' => ['Password must be at least 8 characters'],
        ];

        // Act
        $exception = new ValidationException($errors);

        // Assert
        $this->assertEquals('Password must be at least 8 characters', $exception->getMessage());
        $this->assertEquals($errors, $exception->getErrors());
    }

    public function testConstructorWithStringError(): void
    {
        // Arrange - Error value is a string, not an array
        $errors = [
            'field' => 'This is a string error',
        ];

        // Act
        $exception = new ValidationException($errors);

        // Assert
        $this->assertEquals('This is a string error', $exception->getMessage());
        $this->assertEquals($errors, $exception->getErrors());
    }

    public function testConstructorWithEmptyErrors(): void
    {
        // Arrange - Empty errors array
        $errors = [];

        // Act
        $exception = new ValidationException($errors);

        // Assert
        $this->assertEquals('Validation failed', $exception->getMessage());
        $this->assertEquals([], $exception->getErrors());
    }

    public function testGetErrors(): void
    {
        // Arrange
        $errors = [
            'email' => ['Invalid email format'],
            'name' => ['Name too short'],
        ];
        $exception = new ValidationException($errors);

        // Act
        $result = $exception->getErrors();

        // Assert
        $this->assertEquals($errors, $result);
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function testGetErrorsReturnsEmptyArray(): void
    {
        // Arrange
        $exception = new ValidationException([]);

        // Act
        $result = $exception->getErrors();

        // Assert
        $this->assertEquals([], $result);
        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    public function testExceptionIsThrowable(): void
    {
        // Arrange
        $errors = ['field' => ['Error message']];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Error message');

        // Act
        throw new ValidationException($errors);
    }

    public function testExceptionCanBeCaught(): void
    {
        // Arrange
        $errors = ['test' => ['Test error']];

        try {
            // Act
            throw new ValidationException($errors);
        } catch (ValidationException $e) {
            // Assert
            $this->assertEquals('Test error', $e->getMessage());
            $this->assertEquals($errors, $e->getErrors());
            return;
        }

        $this->fail('ValidationException was not thrown');
    }

    public function testMultipleErrorsForSameField(): void
    {
        // Arrange
        $errors = [
            'password' => [
                'Password is required',
                'Password must be at least 8 characters',
                'Password must contain a number',
            ],
        ];

        // Act
        $exception = new ValidationException($errors);

        // Assert
        $this->assertEquals('Password is required', $exception->getMessage());
        $this->assertEquals($errors, $exception->getErrors());
    }
}
