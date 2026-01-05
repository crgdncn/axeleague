<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\LanesTable;
use Cake\TestSuite\TestCase;

class LanesTableTest extends TestCase
{
    private LanesTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new LanesTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('lanes', $this->table->getTable());
        $this->assertEquals('name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithAllFields(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutArenaId(): void
    {
        $data = [
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('arena_id', $entity->getErrors());
    }

    public function testValidationFailsWithEmptyArenaId(): void
    {
        $data = [
            'arena_id' => '',
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('arena_id', $entity->getErrors());
    }

    public function testValidationFailsWithNonIntegerArenaId(): void
    {
        $data = [
            'arena_id' => 'not-an-integer',
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('arena_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutLaneNumber(): void
    {
        $data = [
            'arena_id' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('lane_number', $entity->getErrors());
    }

    public function testValidationFailsWithEmptyLaneNumber(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => '',
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('lane_number', $entity->getErrors());
    }

    public function testValidationFailsWithNonIntegerLaneNumber(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 'not-an-integer',
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('lane_number', $entity->getErrors());
    }

    public function testValidationFailsWithLaneNumberBelowRange(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 0,
            'name' => 'Lane 0',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('lane_number', $entity->getErrors());
        $this->assertStringContainsString('Lane number must be 1 or 2', (string) $entity->getError('lane_number')['range']);
    }

    public function testValidationFailsWithLaneNumberAboveRange(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 3,
            'name' => 'Lane 3',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('lane_number', $entity->getErrors());
        $this->assertStringContainsString('Lane number must be 1 or 2', (string) $entity->getError('lane_number')['range']);
    }

    public function testValidationSuccessWithLaneNumber1(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithLaneNumber2(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 2,
            'name' => 'Lane 2',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutName(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationFailsWithEmptyName(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => '',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationFailsWithNameTooLong(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => str_repeat('a', 256), // 256 characters, exceeds max of 255
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationSuccessWithNameAtMaxLength(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => str_repeat('a', 255), // Exactly 255 characters
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithEmptyIsActive(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => '',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('is_active', $entity->getErrors());
    }

    public function testValidationFailsWithNonBooleanIsActive(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => 'not-a-boolean',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('is_active', $entity->getErrors());
    }

    public function testValidationSuccessWithIsActiveTrue(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithIsActiveFalse(): void
    {
        $data = [
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => false,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }
}
