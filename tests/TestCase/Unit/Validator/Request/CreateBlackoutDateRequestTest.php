<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\CreateBlackoutDateRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for CreateBlackoutDateRequest validator
 */
class CreateBlackoutDateRequestTest extends TestCase
{
    private CreateBlackoutDateRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CreateBlackoutDateRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithAllRequiredFields(): void
    {
        // Arrange
        $data = [
            'name' => 'Christmas Break',
            'description' => 'Holiday closure',
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Christmas Break', $result['name']);
        $this->assertEquals('Holiday closure', $result['description']);
        $this->assertInstanceOf(\Cake\I18n\DateTime::class, $result['start_date']);
        $this->assertEquals('2024-12-24', $result['start_date']->format('Y-m-d'));
        $this->assertInstanceOf(\Cake\I18n\DateTime::class, $result['end_date']);
        $this->assertEquals('2024-12-26', $result['end_date']->format('Y-m-d'));
        $this->assertIsBool($result['is_active']);
        $this->assertTrue($result['is_active']);
    }

    public function testValidateSuccessWithoutOptionalFields(): void
    {
        // Arrange
        $data = [
            'name' => 'Christmas Break',
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Christmas Break', $result['name']);
        $this->assertNull($result['description']);
        $this->assertInstanceOf(\Cake\I18n\DateTime::class, $result['start_date']);
        $this->assertInstanceOf(\Cake\I18n\DateTime::class, $result['end_date']);
        $this->assertIsBool($result['is_active']);
        $this->assertTrue($result['is_active']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'name' => '  Christmas Break  ',
            'description' => '  Holiday closure  ',
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Christmas Break', $result['name']);
        $this->assertEquals('Holiday closure', $result['description']);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithMissingName(): void
    {
        // Arrange
        $data = [
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Name is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyName(): void
    {
        // Arrange
        $data = [
            'name' => '',
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Name cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'name' => 'A',
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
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
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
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
            'name' => 'Christmas Break',
            'description' => str_repeat('A', 501),
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Description cannot exceed 500 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Start Date Validation ==========

    public function testValidateFailsWithMissingStartDate(): void
    {
        // Arrange
        $data = [
            'name' => 'Christmas Break',
            'end_date' => '2024-12-26',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Start date is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidStartDateFormat(): void
    {
        // Arrange
        $data = [
            'name' => 'Christmas Break',
            'start_date' => '24/12/2024',
            'end_date' => '2024-12-26',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid start date format (use YYYY-MM-DD)');

        // Act
        $this->validator->validate($data);
    }

    // ========== End Date Validation ==========

    public function testValidateFailsWithMissingEndDate(): void
    {
        // Arrange
        $data = [
            'name' => 'Christmas Break',
            'start_date' => '2024-12-24',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('End date is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidEndDateFormat(): void
    {
        // Arrange
        $data = [
            'name' => 'Christmas Break',
            'start_date' => '2024-12-24',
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
            'name' => 'Christmas Break',
            'start_date' => '2024-12-24',
            'end_date' => '2024-12-26',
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
            'name' => '',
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
