<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\DayLanesTable;
use Cake\TestSuite\TestCase;

class DayLanesTableTest extends TestCase
{
    private DayLanesTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new DayLanesTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('day_lanes', $this->table->getTable());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
            'lane_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutLeagueId(): void
    {
        $data = [
            'week_id' => 1,
            'lane_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('league_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutWeekId(): void
    {
        $data = [
            'league_id' => 1,
            'lane_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('week_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutLaneId(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('lane_id', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Leagues'));
        $this->assertTrue($this->table->hasAssociation('Weeks'));
        $this->assertTrue($this->table->hasAssociation('Lanes'));
    }
}
