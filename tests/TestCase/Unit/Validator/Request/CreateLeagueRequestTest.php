<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\CreateLeagueRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for CreateLeagueRequest validator
 */
class CreateLeagueRequestTest extends TestCase
{
    private CreateLeagueRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CreateLeagueRequest();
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Spring League 2024', $result['name']);
        $this->assertIsInt($result['ruleset_id']);
        $this->assertEquals(1, $result['ruleset_id']);
        $this->assertEquals('Monday', $result['day_of_week']);
        $this->assertEquals('18:00:00', $result['time']);
        $this->assertInstanceOf(\Cake\I18n\DateTime::class, $result['start_date']);
        $this->assertEquals('2024-01-01', $result['start_date']->format('Y-m-d'));
        $this->assertInstanceOf(\Cake\I18n\DateTime::class, $result['end_date']);
        $this->assertEquals('2024-03-31', $result['end_date']->format('Y-m-d'));
        $this->assertIsInt($result['duration']);
        $this->assertEquals(90, $result['duration']);
        $this->assertIsBool($result['is_marathon']);
        $this->assertFalse($result['is_marathon']);
        $this->assertIsFloat($result['cost']);
        $this->assertEquals(75.0, $result['cost']);
    }

    public function testValidateSuccessWithOptionalMaxPlayers(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
            'max_players' => 20,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertIsInt($result['max_players']);
        $this->assertEquals(20, $result['max_players']);
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'name' => '  Spring League 2024  ',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('Spring League 2024', $result['name']);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithMissingName(): void
    {
        // Arrange
        $data = [
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League name is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyName(): void
    {
        // Arrange
        $data = [
            'name' => '',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League name cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'name' => 'AB',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League name cannot exceed 100 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Ruleset ID Validation ==========

    public function testValidateFailsWithMissingRulesetId(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Ruleset ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerRulesetId(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 'not-a-number',
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 0,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Ruleset ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Day of Week Validation ==========

    public function testValidateFailsWithMissingDayOfWeek(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Day of week is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidDayOfWeek(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'InvalidDay',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid day of week');

        // Act
        $this->validator->validate($data);
    }

    // ========== Time Validation ==========

    public function testValidateFailsWithMissingTime(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Time is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyTime(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Time cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidTimeFormat(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '25:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid time format (use HH:MM:SS)');

        // Act
        $this->validator->validate($data);
    }

    // ========== Start Date Validation ==========

    public function testValidateFailsWithMissingStartDate(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '01/01/2024',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '31/03/2024',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid end date format (use YYYY-MM-DD)');

        // Act
        $this->validator->validate($data);
    }

    // ========== Duration Validation ==========

    public function testValidateFailsWithMissingDuration(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Duration is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerDuration(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 'not-a-number',
            'is_marathon' => false,
            'cost' => 75.00,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 0,
            'is_marathon' => false,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Duration must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Is Marathon Validation ==========

    public function testValidateFailsWithMissingIsMarathon(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Marathon flag is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidIsMarathon(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => 'not-a-boolean',
            'cost' => 75.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Marathon flag must be true or false');

        // Act
        $this->validator->validate($data);
    }

    // ========== Cost Validation ==========

    public function testValidateFailsWithMissingCost(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Cost is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonDecimalCost(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => -10.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Cost must be zero or positive');

        // Act
        $this->validator->validate($data);
    }

    // ========== Max Players Validation ==========

    public function testValidateFailsWithNonIntegerMaxPlayers(): void
    {
        // Arrange
        $data = [
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'name' => 'Spring League 2024',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2024-01-01',
            'end_date' => '2024-03-31',
            'duration' => 90,
            'is_marathon' => false,
            'cost' => 75.00,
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
            'time' => '25:00:00',
            'start_date' => 'invalid-date',
            'end_date' => 'invalid-date',
            'duration' => 0,
            'is_marathon' => 'not-a-boolean',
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
            $this->assertArrayHasKey('time', $errors);
            $this->assertArrayHasKey('start_date', $errors);
            $this->assertArrayHasKey('end_date', $errors);
            $this->assertArrayHasKey('duration', $errors);
            $this->assertArrayHasKey('is_marathon', $errors);
            $this->assertArrayHasKey('cost', $errors);
        }
    }
}
