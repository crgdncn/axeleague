<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\ForfeitMatchRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for ForfeitMatchRequest validator
 */
class ForfeitMatchRequestTest extends TestCase
{
    private ForfeitMatchRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ForfeitMatchRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidForfeitPlayerId(): void
    {
        // Arrange
        $data = [
            'forfeit_player_id' => 10,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(10, $result['forfeit_player_id']);
    }

    // ========== Forfeit Player ID Validation ==========

    public function testValidateFailsWithMissingForfeitPlayerId(): void
    {
        // Arrange
        $data = [];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Forfeit player ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerForfeitPlayerId(): void
    {
        // Arrange
        $data = [
            'forfeit_player_id' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Forfeit player ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroForfeitPlayerId(): void
    {
        // Arrange
        $data = [
            'forfeit_player_id' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Forfeit player ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeForfeitPlayerId(): void
    {
        // Arrange
        $data = [
            'forfeit_player_id' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Forfeit player ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'forfeit_player_id' => 0,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('forfeit_player_id', $errors);
        }
    }
}
