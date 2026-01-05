<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\ArenasTable;
use Cake\TestSuite\TestCase;

class ArenasTableTest extends TestCase
{
    private ArenasTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new ArenasTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('arenas', $this->table->getTable());
        $this->assertEquals('name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithAllFields(): void
    {
        $data = [
            'name' => 'Arena 1',
            'location' => 'North Side',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithMinimalFields(): void
    {
        $data = [
            'name' => 'Arena 1',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutName(): void
    {
        $data = [
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationFailsWithNameTooLong(): void
    {
        $data = [
            'name' => str_repeat('a', 256),
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationFailsWithLocationTooLong(): void
    {
        $data = [
            'name' => 'Arena 1',
            'location' => str_repeat('a', 256),
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('location', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Lanes'));
    }
}
