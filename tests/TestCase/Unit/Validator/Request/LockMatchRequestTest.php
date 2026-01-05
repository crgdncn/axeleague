<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\LockMatchRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for LockMatchRequest validator
 */
class LockMatchRequestTest extends TestCase
{
    private LockMatchRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new LockMatchRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithValidLaneId(): void
    {
        // Arrange
        $data = [
            'lane_id' => 3,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(3, $result['lane_id']);
    }

    // ========== Lane ID Validation ==========

    public function testValidateFailsWithMissingLaneId(): void
    {
        // Arrange
        $data = [];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Lane ID is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNonIntegerLaneId(): void
    {
        // Arrange
        $data = [
            'lane_id' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Lane ID must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroLaneId(): void
    {
        // Arrange
        $data = [
            'lane_id' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Lane ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeLaneId(): void
    {
        // Arrange
        $data = [
            'lane_id' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Lane ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsError(): void
    {
        // Arrange
        $data = [
            'lane_id' => 0,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('lane_id', $errors);
        }
    }
}
