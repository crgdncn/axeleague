<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\CorrectThrowRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for CorrectThrowRequest validator
 */
class CorrectThrowRequestTest extends TestCase
{
    private CorrectThrowRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CorrectThrowRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidData(): void
    {
        // Arrange
        $data = [
            'target_zone' => 'middle',
            'is_clutch_attempt' => true,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('middle', $result['target_zone']);
        $this->assertTrue($result['is_clutch_attempt']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'target_zone' => '  outer  ',
            'is_clutch_attempt' => false,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('outer', $result['target_zone']);
    }

    // ========== Target Zone Validation ==========

    public function testValidateFailsWithMissingTargetZone(): void
    {
        // Arrange
        $data = [
            'is_clutch_attempt' => false,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Target zone is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyTargetZone(): void
    {
        // Arrange
        $data = [
            'target_zone' => '',
            'is_clutch_attempt' => false,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Target zone cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidTargetZone(): void
    {
        // Arrange
        $data = [
            'target_zone' => 'invalid_zone',
            'is_clutch_attempt' => false,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid target zone');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateSuccessWithAllValidTargetZones(): void
    {
        // Arrange
        $validZones = [
            'miss',
            'outer',
            'middle',
            'bullseye',
            'black_red_line',
            'red_blue_line',
            'clutch_outer',
            'clutch_inner',
            'drop',
            'fault',
        ];

        foreach ($validZones as $zone) {
            $data = [
                'target_zone' => $zone,
                'is_clutch_attempt' => false,
            ];

            // Act
            $result = $this->validator->validate($data);

            // Assert
            $this->assertEquals($zone, $result['target_zone']);
        }
    }

    // ========== Is Clutch Attempt Validation ==========

    public function testValidateFailsWithMissingIsClutchAttempt(): void
    {
        // Arrange
        $data = [
            'target_zone' => 'bullseye',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Clutch attempt flag is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidIsClutchAttempt(): void
    {
        // Arrange
        $data = [
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => 'not-a-boolean',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Clutch attempt must be true or false');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'target_zone' => 'invalid_zone',
            'is_clutch_attempt' => 'not-a-boolean',
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('target_zone', $errors);
            $this->assertArrayHasKey('is_clutch_attempt', $errors);
        }
    }
}
