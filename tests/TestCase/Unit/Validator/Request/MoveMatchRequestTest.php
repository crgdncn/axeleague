<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\MoveMatchRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for MoveMatchRequest validator
 */
class MoveMatchRequestTest extends TestCase
{
    private MoveMatchRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new MoveMatchRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidWeekId(): void
    {
        // Arrange
        $data = [
            'match_id' => '123',
            'week_id' => '5',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertIsInt($result['match_id']);
        $this->assertEquals(123, $result['match_id']);
        $this->assertIsInt($result['week_id']);
        $this->assertEquals(5, $result['week_id']);
    }

    // ========== Week ID Validation ==========

    public function testValidateFailsWithMissingWeekId(): void
    {
        // Arrange
        $data = [
            'match_id' => '123',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Week ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerWeekId(): void
    {
        // Arrange
        $data = [
            'match_id' => '123',
            'week_id' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Week ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroWeekId(): void
    {
        // Arrange
        $data = [
            'match_id' => '123',
            'week_id' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Week ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeWeekId(): void
    {
        // Arrange
        $data = [
            'match_id' => '123',
            'week_id' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Week ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'match_id' => '123',
            'week_id' => 0,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('week_id', $errors);
        }
    }
}
