<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\ExitScoringModeRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for ExitScoringModeRequest validator
 */
class ExitScoringModeRequestTest extends TestCase
{
    private ExitScoringModeRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ExitScoringModeRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidPassword(): void
    {
        // Arrange
        $data = [
            'password' => 'secret123',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('secret123', $result['password']);
    }

    // ========== Password Validation ==========

    public function testValidateFailsWithMissingPassword(): void
    {
        // Arrange
        $data = [];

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
            'password' => '',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Password cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'password' => '',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('password', $errors);
        }
    }
}
