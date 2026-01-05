<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\CreateTournamentRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for CreateTournamentRequest validator
 */
class CreateTournamentRequestTest extends TestCase
{
    private CreateTournamentRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CreateTournamentRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithMaxParticipants(): void
    {
        // Arrange
        $data = [
            'max_participants' => 16,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertIsInt($result['max_participants']);
        $this->assertEquals(16, $result['max_participants']);
    }

    public function testValidateSuccessWithoutMaxParticipants(): void
    {
        // Arrange
        $data = [];

        // Act
        $result = $this->validator->validate($data);

        // Assert - transform() provides default value of 16
        $this->assertIsInt($result['max_participants']);
        $this->assertEquals(16, $result['max_participants']);
    }

    // ========== Max Participants Validation ==========

    public function testValidateFailsWithNonIntegerMaxParticipants(): void
    {
        // Arrange
        $data = [
            'max_participants' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Max participants must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithOneMaxParticipant(): void
    {
        // Arrange
        $data = [
            'max_participants' => 1,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Max participants must be at least 2');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroMaxParticipants(): void
    {
        // Arrange
        $data = [
            'max_participants' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Max participants must be at least 2');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeMaxParticipants(): void
    {
        // Arrange
        $data = [
            'max_participants' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Max participants must be at least 2');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'max_participants' => 1,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('max_participants', $errors);
        }
    }
}
