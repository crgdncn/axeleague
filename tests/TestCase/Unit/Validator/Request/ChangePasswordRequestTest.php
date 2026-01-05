<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\ChangePasswordRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for ChangePasswordRequest validator
 */
class ChangePasswordRequestTest extends TestCase
{
    private ChangePasswordRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ChangePasswordRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidPasswords(): void
    {
        // Arrange
        $data = [
            'current_password' => 'oldpassword',
            'new_password' => 'newpassword123',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('oldpassword', $result['current_password']);
        $this->assertEquals('newpassword123', $result['new_password']);
    }

    // ========== Current Password Validation ==========

    public function testValidateFailsWithMissingCurrentPassword(): void
    {
        // Arrange
        $data = [
            'new_password' => 'newpassword123',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Current password is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyCurrentPassword(): void
    {
        // Arrange
        $data = [
            'current_password' => '',
            'new_password' => 'newpassword123',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Current password cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    // ========== New Password Validation ==========

    public function testValidateFailsWithMissingNewPassword(): void
    {
        // Arrange
        $data = [
            'current_password' => 'oldpassword',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('New password is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyNewPassword(): void
    {
        // Arrange
        $data = [
            'current_password' => 'oldpassword',
            'new_password' => '',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('New password cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNewPasswordTooShort(): void
    {
        // Arrange
        $data = [
            'current_password' => 'oldpassword',
            'new_password' => 'short',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('New password must be at least 8 characters');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNewPasswordTooLong(): void
    {
        // Arrange
        $data = [
            'current_password' => 'oldpassword',
            'new_password' => str_repeat('a', 256),
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('New password cannot exceed 255 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'current_password' => '',
            'new_password' => 'short',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('current_password', $errors);
            $this->assertArrayHasKey('new_password', $errors);
        }
    }
}
