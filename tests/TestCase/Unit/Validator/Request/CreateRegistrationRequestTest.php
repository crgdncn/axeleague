<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\CreateRegistrationRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for CreateRegistrationRequest validator
 */
class CreateRegistrationRequestTest extends TestCase
{
    private CreateRegistrationRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CreateRegistrationRequest();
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
            'league_id' => 5,
            'amount' => 50.00,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(5, $result['league_id']);
        $this->assertEquals(50.00, $result['amount']);
    }

    public function testValidateSuccessWithZeroAmount(): void
    {
        // Arrange
        $data = [
            'league_id' => 5,
            'amount' => 0,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(5, $result['league_id']);
        $this->assertEquals(0, $result['amount']);
    }

    // ========== League ID Validation ==========

    public function testValidateFailsWithMissingLeagueId(): void
    {
        // Arrange
        $data = [
            'amount' => 50.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerLeagueId(): void
    {
        // Arrange
        $data = [
            'league_id' => 'not-a-number',
            'amount' => 50.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroLeagueId(): void
    {
        // Arrange
        $data = [
            'league_id' => 0,
            'amount' => 50.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeLeagueId(): void
    {
        // Arrange
        $data = [
            'league_id' => -5,
            'amount' => 50.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Amount Validation ==========

    public function testValidateFailsWithMissingAmount(): void
    {
        // Arrange
        $data = [
            'league_id' => 5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Amount is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonDecimalAmount(): void
    {
        // Arrange
        $data = [
            'league_id' => 5,
            'amount' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Amount must be a valid decimal number');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeAmount(): void
    {
        // Arrange
        $data = [
            'league_id' => 5,
            'amount' => -10.00,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Amount must be zero or positive');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'league_id' => -1,
            'amount' => -50.00,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('league_id', $errors);
            $this->assertArrayHasKey('amount', $errors);
        }
    }
}
