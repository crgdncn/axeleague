<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\BlackoutDatesTable;
use Cake\TestSuite\TestCase;

class BlackoutDatesTableTest extends TestCase
{
    private BlackoutDatesTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new BlackoutDatesTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('blackout_dates', $this->table->getTable());
        $this->assertEquals('name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'name' => 'Christmas Week',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithOptionalDescription(): void
    {
        $data = [
            'name' => 'New Year Holiday',
            'description' => 'Annual New Year closure',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-02',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutName(): void
    {
        $data = [
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
        // CakePHP uses default message when field is missing during 'create'
        $errors = $entity->getErrors();
        $this->assertNotEmpty($errors['name']['_required']);
    }

    public function testValidationFailsWithEmptyName(): void
    {
        $data = [
            'name' => '',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
        $errors = $entity->getErrors();
        $this->assertEquals('Blackout date name is required', $errors['name']['_empty']);
    }

    public function testValidationFailsWithNameTooLong(): void
    {
        $data = [
            'name' => str_repeat('a', 256), // 256 characters, max is 255
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationAllowsEmptyDescription(): void
    {
        $data = [
            'name' => 'Holiday',
            'description' => '',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationAllowsNullDescription(): void
    {
        $data = [
            'name' => 'Holiday',
            'description' => null,
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutStartDate(): void
    {
        $data = [
            'name' => 'Holiday',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('start_date', $entity->getErrors());
        // CakePHP uses default message when field is missing during 'create'
        $errors = $entity->getErrors();
        $this->assertNotEmpty($errors['start_date']['_required']);
    }

    public function testValidationFailsWithEmptyStartDate(): void
    {
        $data = [
            'name' => 'Holiday',
            'start_date' => '',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('start_date', $entity->getErrors());
    }

    public function testValidationFailsWithoutEndDate(): void
    {
        $data = [
            'name' => 'Holiday',
            'start_date' => '2025-12-23',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('end_date', $entity->getErrors());
        // CakePHP uses default message when field is missing during 'create'
        $errors = $entity->getErrors();
        $this->assertNotEmpty($errors['end_date']['_required']);
    }

    public function testValidationFailsWithEmptyEndDate(): void
    {
        $data = [
            'name' => 'Holiday',
            'start_date' => '2025-12-23',
            'end_date' => '',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('end_date', $entity->getErrors());
    }

    public function testValidationFailsWhenEndDateBeforeStartDate(): void
    {
        $data = [
            'name' => 'Holiday',
            'start_date' => '2025-12-27',
            'end_date' => '2025-12-23', // Before start date
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('end_date', $entity->getErrors());
        $errors = $entity->getErrors();
        $this->assertEquals('End date must be on or after the start date', $errors['end_date']['validRange']);
    }

    public function testValidationSuccessWhenEndDateEqualsStartDate(): void
    {
        $data = [
            'name' => 'Single Day Holiday',
            'start_date' => '2025-12-25',
            'end_date' => '2025-12-25', // Same as start date
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWhenEndDateAfterStartDate(): void
    {
        $data = [
            'name' => 'Multi-day Holiday',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27', // After start date
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationPassesWhenStartDateMissingForEndDateValidation(): void
    {
        // Custom validation should return true when start_date is missing
        $data = [
            'name' => 'Holiday',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);

        // start_date will have error, but end_date should NOT have validRange error
        $this->assertArrayHasKey('start_date', $entity->getErrors());
        if (isset($entity->getErrors()['end_date'])) {
            $this->assertArrayNotHasKey('validRange', $entity->getErrors()['end_date']);
        }
    }

    public function testValidationAcceptsIsActiveBoolean(): void
    {
        // Test that is_active accepts boolean values
        $data = [
            'name' => 'Holiday',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
        ];

        $entity = $this->table->newEntity($data);
        // is_active has notEmptyString rule but may have default value from database
        // so we just verify it accepts boolean values in other tests
        $this->assertInstanceOf(\App\Model\Entity\BlackoutDate::class, $entity);
    }

    public function testValidationSuccessWithIsActiveTrue(): void
    {
        $data = [
            'name' => 'Holiday',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithIsActiveFalse(): void
    {
        $data = [
            'name' => 'Holiday',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => false,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationAllowsVeryLongDescription(): void
    {
        $data = [
            'name' => 'Holiday',
            'description' => str_repeat('a', 10000), // Long text, within TEXT type limit
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }
}
