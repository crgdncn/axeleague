<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\RulesetsTable;
use Cake\TestSuite\TestCase;

class RulesetsTableTest extends TestCase
{
    private RulesetsTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new RulesetsTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('rulesets', $this->table->getTable());
        $this->assertEquals('name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'name' => 'Standard Rules',
            'description' => 'Standard tournament rules',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutName(): void
    {
        $data = [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationFailsWithoutBullseyePoints(): void
    {
        $data = [
            'name' => 'Standard Rules',
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('bullseye_points', $entity->getErrors());
    }

    public function testValidationFailsWithNameTooLong(): void
    {
        $data = [
            'name' => str_repeat('a', 256),
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Leagues'));
    }
}
