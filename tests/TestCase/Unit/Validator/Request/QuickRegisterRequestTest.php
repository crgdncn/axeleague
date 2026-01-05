<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\QuickRegisterRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for QuickRegisterRequest validator
 */
class QuickRegisterRequestTest extends TestCase
{
    private QuickRegisterRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new QuickRegisterRequest();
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
            'email' => 'player@example.com',
            'name' => 'John Smith',
            'league_id' => 10,
            'auto_approve' => true,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('player@example.com', $result['email']);
        $this->assertEquals('John Smith', $result['name']);
        $this->assertEquals(10, $result['league_id']);
        $this->assertTrue($result['auto_approve']);
    }

    public function testValidateSuccessWithoutAutoApprove(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'name' => 'John Smith',
            'league_id' => 5,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('player@example.com', $result['email']);
        $this->assertEquals('John Smith', $result['name']);
        $this->assertEquals(5, $result['league_id']);
        $this->assertFalse($result['auto_approve']); // Transform includes default value
    }

    public function testValidateTrimsWhitespace(): void
    {
        // Arrange
        $data = [
            'email' => '  player@example.com  ',
            'name' => '  John Smith  ',
            'league_id' => 10,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals('player@example.com', $result['email']);
        $this->assertEquals('John Smith', $result['name']);
    }

    // ========== Email Validation ==========

    public function testValidateFailsWithMissingEmail(): void
    {
        // Arrange
        $data = [
            'name' => 'John Smith',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyEmail(): void
    {
        // Arrange
        $data = [
            'email' => '',
            'name' => 'John Smith',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithInvalidEmail(): void
    {
        // Arrange
        $data = [
            'email' => 'not-an-email',
            'name' => 'John Smith',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Please provide a valid email address');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmailTooLong(): void
    {
        // Arrange
        $data = [
            'email' => str_repeat('a', 250) . '@example.com', // 262 characters
            'name' => 'John Smith',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email cannot exceed 255 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== Name Validation ==========

    public function testValidateFailsWithMissingName(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player name is required');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithEmptyName(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'name' => '',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player name cannot be empty');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNameTooShort(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'name' => 'A',
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player name must be at least 2 characters');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNameTooLong(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'name' => str_repeat('A', 101),
            'league_id' => 10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Player name cannot exceed 100 characters');

        // Act
        $this->validator->validate($data);
    }

    // ========== League ID Validation ==========

    public function testValidateFailsWithMissingLeagueId(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'name' => 'John Smith',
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
            'email' => 'player@example.com',
            'name' => 'John Smith',
            'league_id' => 'not-a-number',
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
            'email' => 'player@example.com',
            'name' => 'John Smith',
            'league_id' => 0,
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
            'email' => 'player@example.com',
            'name' => 'John Smith',
            'league_id' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('League ID must be a positive integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Auto Approve Validation ==========

    public function testValidateFailsWithInvalidAutoApprove(): void
    {
        // Arrange
        $data = [
            'email' => 'player@example.com',
            'name' => 'John Smith',
            'league_id' => 10,
            'auto_approve' => 'not-a-boolean',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Auto approve must be true or false');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'email' => 'invalid-email',
            'name' => 'A',
            'league_id' => -1,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('email', $errors);
            $this->assertArrayHasKey('name', $errors);
            $this->assertArrayHasKey('league_id', $errors);
        }
    }
}
