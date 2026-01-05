<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\RecordThrowRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for RecordThrowRequest validator
 */
class RecordThrowRequestTest extends TestCase
{
    private RecordThrowRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new RecordThrowRequest();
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
            'player_id' => 10,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(10, $result['player_id']);
        $this->assertEquals('bullseye', $result['target_zone']);
        $this->assertFalse($result['is_clutch_attempt']);
        $this->assertEquals(1, $result['round_number']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'player_id' => 10,
            'target_zone' => '  bullseye  ',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('bullseye', $result['target_zone']);
    }

    // ========== Player ID Validation ==========

    public function testValidateFailsWithMissingPlayerId(): void
    {
        // Arrange
        $data = [
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerPlayerId(): void
    {
        // Arrange
        $data = [
            'player_id' => 'not-a-number',
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroPlayerId(): void
    {
        // Arrange
        $data = [
            'player_id' => 0,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 1,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Target Zone Validation ==========

    public function testValidateFailsWithMissingTargetZone(): void
    {
        // Arrange
        $data = [
            'player_id' => 10,
            'is_clutch_attempt' => false,
            'round_number' => 1,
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
            'player_id' => 10,
            'target_zone' => '',
            'is_clutch_attempt' => false,
            'round_number' => 1,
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
            'player_id' => 10,
            'target_zone' => 'invalid_zone',
            'is_clutch_attempt' => false,
            'round_number' => 1,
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
                'player_id' => 10,
                'target_zone' => $zone,
                'is_clutch_attempt' => false,
                'round_number' => 1,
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
            'player_id' => 10,
            'target_zone' => 'bullseye',
            'round_number' => 1,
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
            'player_id' => 10,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => 'not-a-boolean',
            'round_number' => 1,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Clutch attempt must be true or false');

        // Act
        $this->validator->validate($data);
    }

    // ========== Round Number Validation ==========

    public function testValidateFailsWithMissingRoundNumber(): void
    {
        // Arrange
        $data = [
            'player_id' => 10,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Round number is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerRoundNumber(): void
    {
        // Arrange
        $data = [
            'player_id' => 10,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Round number must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroRoundNumber(): void
    {
        // Arrange
        $data = [
            'player_id' => 10,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'round_number' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Round number must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'player_id' => 0,
            'target_zone' => 'invalid_zone',
            'is_clutch_attempt' => 'not-a-boolean',
            'round_number' => 0,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('player_id', $errors);
            $this->assertArrayHasKey('target_zone', $errors);
            $this->assertArrayHasKey('is_clutch_attempt', $errors);
            $this->assertArrayHasKey('round_number', $errors);
        }
    }
}
