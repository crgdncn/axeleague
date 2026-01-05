<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\CreateRulesetRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for CreateRulesetRequest validator
 */
class CreateRulesetRequestTest extends TestCase
{
    private CreateRulesetRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CreateRulesetRequest();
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
            'name' => 'WATL Standard',
            'description' => 'World Axe Throwing League standard rules',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('WATL Standard', $result['name']);
        $this->assertEquals('World Axe Throwing League standard rules', $result['description']);
        $this->assertIsInt($result['bullseye_points']);
        $this->assertEquals(6, $result['bullseye_points']);
        $this->assertIsInt($result['middle_ring_points']);
        $this->assertEquals(4, $result['middle_ring_points']);
        $this->assertIsInt($result['outer_ring_points']);
        $this->assertEquals(2, $result['outer_ring_points']);
        $this->assertIsInt($result['clutch_outer_points']);
        $this->assertEquals(7, $result['clutch_outer_points']);
        $this->assertIsInt($result['clutch_inner_points']);
        $this->assertEquals(10, $result['clutch_inner_points']);
        $this->assertIsBool($result['allows_line_scoring']);
        $this->assertTrue($result['allows_line_scoring']);
        $this->assertIsInt($result['black_red_line_points']);
        $this->assertEquals(3, $result['black_red_line_points']);
        $this->assertIsInt($result['red_blue_line_points']);
        $this->assertEquals(5, $result['red_blue_line_points']);
        $this->assertIsBool($result['is_active']);
        $this->assertTrue($result['is_active']);
    }

    public function testValidateSuccessWithoutOptionalFields(): void
    {
        // Arrange
        $data = [
            'name' => 'Simple Ruleset',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => false,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Simple Ruleset', $result['name']);
        $this->assertNull($result['description']);
        $this->assertIsBool($result['allows_line_scoring']);
        $this->assertFalse($result['allows_line_scoring']);
        $this->assertIsInt($result['black_red_line_points']);
        $this->assertEquals(0, $result['black_red_line_points']);
        $this->assertIsInt($result['red_blue_line_points']);
        $this->assertEquals(0, $result['red_blue_line_points']);
        $this->assertIsBool($result['is_active']);
        $this->assertTrue($result['is_active']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'name' => '  WATL Standard  ',
            'description' => '  World Axe Throwing League standard rules  ',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('WATL Standard', $result['name']);
        $this->assertEquals('World Axe Throwing League standard rules', $result['description']);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithMissingName(): void
    {
        // Arrange
        $data = [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Ruleset name is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyName(): void
    {
        // Arrange
        $data = [
            'name' => '',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Ruleset name cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'name' => 'AB',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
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
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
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
            'name' => 'WATL Standard',
            'description' => str_repeat('A', 501),
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Description cannot exceed 500 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Point Values Validation ==========

    public function testValidateFailsWithMissingBullseyePoints(): void
    {
        // Arrange
        $data = [
            'name' => 'WATL Standard',
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Bullseye points is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerBullseyePoints(): void
    {
        // Arrange
        $data = [
            'name' => 'WATL Standard',
            'bullseye_points' => 'not-a-number',
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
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
            'name' => 'WATL Standard',
            'bullseye_points' => -1,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Bullseye points must be zero or positive');

        // Act
        $this->validator->validate($data);
    }

    // ========== Line Scoring Validation ==========

    public function testValidateFailsWithMissingAllowsLineScoring(): void
    {
        // Arrange
        $data = [
            'name' => 'WATL Standard',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Line scoring flag is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidAllowsLineScoring(): void
    {
        // Arrange
        $data = [
            'name' => 'WATL Standard',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => 'not-a-boolean',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Line scoring flag must be true or false');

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
            'middle_ring_points' => 'not-a-number',
            'outer_ring_points' => -1,
            'clutch_outer_points' => -1,
            'clutch_inner_points' => -1,
            'allows_line_scoring' => 'not-a-boolean',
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
            $this->assertArrayHasKey('middle_ring_points', $errors);
            $this->assertArrayHasKey('allows_line_scoring', $errors);
        }
    }
}
