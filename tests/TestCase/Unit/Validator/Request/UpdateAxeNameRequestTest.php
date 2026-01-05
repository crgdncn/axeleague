<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateAxeNameRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateAxeNameRequest validator
 */
class UpdateAxeNameRequestTest extends TestCase
{
    private UpdateAxeNameRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateAxeNameRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidAxeName(): void
    {
        // Arrange
        $data = [
            'axe_name' => 'Thor',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Thor', $result['axe_name']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'axe_name' => '  Mjolnir  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Mjolnir', $result['axe_name']);
    }

    // ========== Axe Name Validation ==========

    public function testValidateFailsWithMissingAxeName(): void
    {
        // Arrange
        $data = [];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Axe name is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyAxeName(): void
    {
        // Arrange
        $data = [
            'axe_name' => '',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Axe name cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithAxeNameTooShort(): void
    {
        // Arrange
        $data = [
            'axe_name' => 'A',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Axe name must be at least 2 characters');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithAxeNameTooLong(): void
    {
        // Arrange
        $data = [
            'axe_name' => str_repeat('A', 101),
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Axe name cannot exceed 100 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'axe_name' => 'A',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('axe_name', $errors);
        }
    }
}
