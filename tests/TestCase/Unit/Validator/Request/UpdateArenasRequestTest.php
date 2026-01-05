<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\UpdateArenasRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UpdateArenasRequest validator
 */
class UpdateArenasRequestTest extends TestCase
{
    private UpdateArenasRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UpdateArenasRequest();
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
            'arena_ids' => [1, 2, 3],
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals([1, 2, 3], $result['arena_ids']);
    }

    public function testValidateSuccessWithSingleArena(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [5],
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals([5], $result['arena_ids']);
    }

    // ========== Arena IDs Required ==========

    public function testValidateFailsWithMissingArenaIds(): void
    {
        // Arrange
        $data = [];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Arena IDs are required');

        // Act
        $this->validator->validate($data);
    }

    // ========== Arena IDs Must Be Array ==========

    public function testValidateFailsWithNonArrayArenaIds(): void
    {
        // Arrange
        $data = [
            'arena_ids' => 'not-an-array',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Arena IDs must be an array');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNullArenaIds(): void
    {
        // Arrange
        $data = [
            'arena_ids' => null,
        ];

        // Assert - null is caught by the array check first
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('At least one arena must be selected');

        // Act
        $this->validator->validate($data);
    }

    // ========== Arena IDs Cannot Be Empty ==========

    public function testValidateFailsWithEmptyArenaIdsArray(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('At least one arena must be selected');

        // Act
        $this->validator->validate($data);
    }

    // ========== Arena IDs Must Be Valid Integers ==========

    public function testValidateFailsWithStringArenaId(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [1, 'two', 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('All arena IDs must be positive integers');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroArenaId(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [1, 0, 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('All arena IDs must be positive integers');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativeArenaId(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [1, -5, 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('All arena IDs must be positive integers');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithFloatArenaId(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [1, 2.5, 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('All arena IDs must be positive integers');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithArrayArenaId(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [1, [2], 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('All arena IDs must be positive integers');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNullArenaIdInArray(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [1, null, 3],
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('All arena IDs must be positive integers');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsErrors(): void
    {
        // Arrange
        $data = [
            'arena_ids' => [],
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('arena_ids', $errors);
        }
    }
}
