<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\MoveRegistrationsRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for MoveRegistrationsRequest validator
 */
class MoveRegistrationsRequestTest extends TestCase
{
    private MoveRegistrationsRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new MoveRegistrationsRequest();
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
            'registration_ids' => [1, 2, 3],
            'target_league_id' => 10,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals([1, 2, 3], $result['registration_ids']);
        $this->assertEquals(10, $result['target_league_id']);
    }

    // ========== Registration IDs Validation ==========

    public function testValidateFailsWithMissingRegistrationIds(): void
    {
        // Arrange
        $data = [
            'target_league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Registration IDs are required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonArrayRegistrationIds(): void
    {
        // Arrange
        $data = [
            'registration_ids' => 'not-an-array',
            'target_league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Registration IDs must be an array');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyRegistrationIdsArray(): void
    {
        // Arrange
        $data = [
            'registration_ids' => [],
            'target_league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Registration IDs array cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    // ========== Target League ID Validation ==========

    public function testValidateFailsWithMissingTargetLeagueId(): void
    {
        // Arrange
        $data = [
            'registration_ids' => [1, 2, 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Target league ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerTargetLeagueId(): void
    {
        // Arrange
        $data = [
            'registration_ids' => [1, 2, 3],
            'target_league_id' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Target league ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroTargetLeagueId(): void
    {
        // Arrange
        $data = [
            'registration_ids' => [1, 2, 3],
            'target_league_id' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Target league ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeTargetLeagueId(): void
    {
        // Arrange
        $data = [
            'registration_ids' => [1, 2, 3],
            'target_league_id' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Target league ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'registration_ids' => [],
            'target_league_id' => -1,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('registration_ids', $errors);
            $this->assertArrayHasKey('target_league_id', $errors);
        }
    }
}
