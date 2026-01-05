<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateLeagueRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateLeagueRequest validator
 */
class UpdateLeagueRequestTest extends TestCase
{
    private UpdateLeagueRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateLeagueRequest();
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
            'name' => 'Updated League',
            'ruleset_id' => 2,
            'day_of_week' => 'Tuesday',
            'time' => '19:00:00',
            'start_date' => '2024-02-01',
            'end_date' => '2024-04-30',
            'duration' => 120,
            'is_marathon' => true,
            'cost' => 100.00,
            'max_players' => 30,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Updated League', $result['name']);
        $this->assertEquals(2, $result['ruleset_id']);
        $this->assertEquals('Tuesday', $result['day_of_week']);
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
            'name' => '  Updated League  ',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Updated League', $result['name']);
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
        $this->expectExceptionMessage('League name must be at least 3 characters');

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
        $this->expectExceptionMessage('League name cannot exceed 100 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Ruleset ID Validation ==========

    public function testValidateFailsWithNonIntegerRulesetId(): void
    {
        // Arrange
        $data = [
            'ruleset_id' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Ruleset ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroRulesetId(): void
    {
        // Arrange
        $data = [
            'ruleset_id' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Ruleset ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Day of Week Validation ==========

    public function testValidateFailsWithInvalidDayOfWeek(): void
    {
        // Arrange
        $data = [
            'day_of_week' => 'InvalidDay',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid day of week');

        // Act
        $this->validator->validate($data);
    }

    // ========== Time Validation ==========

    public function testValidateFailsWithInvalidTimeFormat(): void
    {
        // Arrange
        $data = [
            'time' => '25:00:00',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid time format (use HH:MM:SS)');

        // Act
        $this->validator->validate($data);
    }

    // ========== Date Validation ==========

    public function testValidateFailsWithInvalidStartDateFormat(): void
    {
        // Arrange
        $data = [
            'start_date' => '01/01/2024',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid start date format (use YYYY-MM-DD)');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidEndDateFormat(): void
    {
        // Arrange
        $data = [
            'end_date' => '31/03/2024',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid end date format (use YYYY-MM-DD)');

        // Act
        $this->validator->validate($data);
    }

    // ========== Duration Validation ==========

    public function testValidateFailsWithNonIntegerDuration(): void
    {
        // Arrange
        $data = [
            'duration' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Duration must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroDuration(): void
    {
        // Arrange
        $data = [
            'duration' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Duration must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Is Marathon Validation ==========

    public function testValidateFailsWithInvalidIsMarathon(): void
    {
        // Arrange
        $data = [
            'is_marathon' => 'not-a-boolean',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Marathon flag must be true or false');

        // Act
        $this->validator->validate($data);
    }

    // ========== Cost Validation ==========

    public function testValidateFailsWithNonDecimalCost(): void
    {
        // Arrange
        $data = [
            'cost' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Cost must be a valid decimal number');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeCost(): void
    {
        // Arrange
        $data = [
            'cost' => -10.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Cost must be zero or positive');

        // Act
        $this->validator->validate($data);
    }

    // ========== Min Players Validation ==========

    public function testValidateSuccessWithMinPlayers(): void
    {
        // Arrange
        $data = [
            'min_players' => 8,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(8, $result['min_players']);
        $this->assertIsInt($result['min_players']);
    }

    public function testValidateFailsWithNonIntegerMinPlayers(): void
    {
        // Arrange
        $data = [
            'min_players' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Min players must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroMinPlayers(): void
    {
        // Arrange
        $data = [
            'min_players' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Min players must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Max Players Validation ==========

    public function testValidateFailsWithNonIntegerMaxPlayers(): void
    {
        // Arrange
        $data = [
            'max_players' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Max players must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroMaxPlayers(): void
    {
        // Arrange
        $data = [
            'max_players' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Max players must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'name' => 'AB',
            'ruleset_id' => 0,
            'day_of_week' => 'InvalidDay',
            'cost' => -10.00,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('name', $errors);
            $this->assertArrayHasKey('ruleset_id', $errors);
            $this->assertArrayHasKey('day_of_week', $errors);
            $this->assertArrayHasKey('cost', $errors);
        }
    }
}
