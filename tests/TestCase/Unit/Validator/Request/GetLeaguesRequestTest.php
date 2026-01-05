<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Model\Enum\LeagueStatus;
use App\Validator\Request\GetLeaguesRequest;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for GetLeaguesRequest validator
 */
class GetLeaguesRequestTest extends TestCase
{
    private GetLeaguesRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new GetLeaguesRequest();
    }

    protected function tearDown(): void
    {
        unset($this->validator);
        parent::tearDown();
    }

    // ========== Success Cases ==========

    public function testValidateSuccessWithNoParameters(): void
    {
        // Arrange
        $data = [];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertNull($result['status']);
    }

    public function testValidateSuccessWithValidStatus(): void
    {
        // Arrange
        $data = [
            'status' => 'upcoming',
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertInstanceOf(LeagueStatus::class, $result['status']);
        $this->assertEquals(LeagueStatus::UPCOMING, $result['status']);
    }

    public function testValidateSuccessWithAllValidStatuses(): void
    {
        $validStatuses = [
            'upcoming' => LeagueStatus::UPCOMING,
            'active' => LeagueStatus::ACTIVE,
            'completed' => LeagueStatus::COMPLETED,
        ];

        foreach ($validStatuses as $statusString => $expectedEnum) {
            // Arrange
            $data = ['status' => $statusString];

            // Act
            $result = $this->validator->validate($data);

            // Assert
            $this->assertInstanceOf(LeagueStatus::class, $result['status']);
            $this->assertEquals($expectedEnum, $result['status']);
        }
    }

    public function testValidateSuccessWithValidPagination(): void
    {
        // Arrange
        $data = [
            'page' => 2,
            'per_page' => 25,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(2, $result['page']);
        $this->assertEquals(25, $result['per_page']);
    }

    public function testValidateSuccessWithAllParameters(): void
    {
        // Arrange
        $data = [
            'status' => 'active',
            'page' => 3,
            'per_page' => 50,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertInstanceOf(LeagueStatus::class, $result['status']);
        $this->assertEquals(LeagueStatus::ACTIVE, $result['status']);
        $this->assertEquals(3, $result['page']);
        $this->assertEquals(50, $result['per_page']);
    }

    // ========== Status Validation ==========

    public function testValidateFailsWithInvalidStatus(): void
    {
        // Arrange
        $data = [
            'status' => 'invalid',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Status must be one of: upcoming, active, completed');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNumericStatus(): void
    {
        // Arrange
        $data = [
            'status' => 123,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Status must be one of: upcoming, active, completed');

        // Act
        $this->validator->validate($data);
    }

    // ========== Page Validation ==========

    public function testValidateFailsWithNonIntegerPage(): void
    {
        // Arrange
        $data = [
            'page' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Page must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroPage(): void
    {
        // Arrange
        $data = [
            'page' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Page must be greater than 0');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativePage(): void
    {
        // Arrange
        $data = [
            'page' => -5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Page must be greater than 0');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithFloatPage(): void
    {
        // Arrange
        $data = [
            'page' => 2.5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Page must be an integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== Per Page Validation ==========

    public function testValidateFailsWithNonIntegerPerPage(): void
    {
        // Arrange
        $data = [
            'per_page' => 'not-a-number',
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Per page must be an integer');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithZeroPerPage(): void
    {
        // Arrange
        $data = [
            'per_page' => 0,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Per page must be greater than 0');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithNegativePerPage(): void
    {
        // Arrange
        $data = [
            'per_page' => -10,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Per page must be greater than 0');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateFailsWithPerPageExceedingMax(): void
    {
        // Arrange
        $data = [
            'per_page' => 101,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Per page cannot exceed 100');

        // Act
        $this->validator->validate($data);
    }

    public function testValidateSuccessWithPerPageAtMax(): void
    {
        // Arrange
        $data = [
            'per_page' => 100,
        ];

        // Act
        $result = $this->validator->validate($data);

        // Assert
        $this->assertEquals(100, $result['per_page']);
    }

    public function testValidateFailsWithFloatPerPage(): void
    {
        // Arrange
        $data = [
            'per_page' => 25.5,
        ];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Per page must be an integer');

        // Act
        $this->validator->validate($data);
    }

    // ========== ValidationException Tests ==========

    public function testValidationExceptionContainsAllErrors(): void
    {
        // Arrange
        $data = [
            'status' => 'invalid',
            'page' => -1,
            'per_page' => 150,
        ];

        try {
            // Act
            $this->validator->validate($data);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            // Assert
            $errors = $e->getErrors();
            $this->assertArrayHasKey('status', $errors);
            $this->assertArrayHasKey('page', $errors);
            $this->assertArrayHasKey('per_page', $errors);
        }
    }

    /**
     * Test defensive code that throws exception if enum conversion fails
     * Covers line 49 - defensive check for invalid status that bypassed validation
     *
     * This creates a test validator subclass that allows invalid statuses through,
     * then verifies the defensive enum conversion check throws the correct exception.
     */
    public function testValidateThrowsExceptionWhenEnumConversionFails(): void
    {
        // Create an anonymous subclass that bypasses the inList validation
        $validator = new class extends GetLeaguesRequest {
            protected function validationRules(\Cake\Validation\Validator $validator): \Cake\Validation\Validator
            {
                // Don't add the inList rule - just allow any string
                $validator->allowEmptyString('status');

                return $validator;
            }
        };

        // Data with a status that will bypass validation but fail enum conversion
        $data = ['status' => 'invalid_status_not_in_enum'];

        // Assert
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Status must be one of: upcoming, active, completed');

        // Act
        $validator->validate($data);
    }
}
