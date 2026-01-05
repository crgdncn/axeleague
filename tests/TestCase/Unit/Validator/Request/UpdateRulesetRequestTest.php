<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateRulesetRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateRulesetRequest validator
 */
class UpdateRulesetRequestTest extends TestCase
{
    private UpdateRulesetRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateRulesetRequest();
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
            'name' => 'Updated Ruleset',
            'description' => 'Updated description',
            'bullseye_points' => 8,
            'middle_ring_points' => 5,
            'outer_ring_points' => 3,
            'clutch_outer_points' => 9,
            'clutch_inner_points' => 12,
            'allows_line_scoring' => false,
            'black_red_line_points' => 4,
            'red_blue_line_points' => 6,
            'is_active' => true,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Updated Ruleset', $result['name']);
        $this->assertEquals(8, $result['bullseye_points']);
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
            'name' => '  Updated Ruleset  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Updated Ruleset', $result['name']);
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
        $this->expectExceptionMessage('Ruleset name must be at least 3 characters');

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
        $this->expectExceptionMessage('Ruleset name cannot exceed 100 characters');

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

    // ========== Point Values Validation ==========

    public function testValidateFailsWithNonIntegerBullseyePoints(): void
    {
        // Arrange
        $data = [
            'bullseye_points' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Bullseye points must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeBullseyePoints(): void
    {
        // Arrange
        $data = [
            'bullseye_points' => -1,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Bullseye points must be zero or positive');

        // Act
        $this->validator->validate($data);
    }

    // ========== Line Scoring Validation ==========

    public function testValidateFailsWithInvalidAllowsLineScoring(): void
    {
        // Arrange
        $data = [
            'allows_line_scoring' => 'not-a-boolean',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Line scoring flag must be true or false');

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
            'bullseye_points' => -1,
            'allows_line_scoring' => 'not-a-boolean',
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
            $this->assertArrayHasKey('bullseye_points', $errors);
            $this->assertArrayHasKey('allows_line_scoring', $errors);
            $this->assertArrayHasKey('is_active', $errors);
        }
    }
}
