<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\LeaguesTable;
use Cake\TestSuite\TestCase;

class LeaguesTableTest extends TestCase
{
    private LeaguesTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new LeaguesTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('leagues', $this->table->getTable());
        $this->assertEquals('name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithAllFields(): void
    {
        $data = [
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
            'enrolled_players' => 0,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutName(): void
    {
        $data = [
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testValidationFailsWithoutDayOfWeek(): void
    {
        $data = [
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('day_of_week', $entity->getErrors());
    }

    public function testValidationFailsWithoutTime(): void
    {
        $data = [
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('time', $entity->getErrors());
    }

    public function testValidationFailsWithDurationTooLow(): void
    {
        $data = [
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 0,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('duration', $entity->getErrors());
    }

    public function testValidationFailsWithDurationTooHigh(): void
    {
        $data = [
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 9,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('duration', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Rulesets'));
        $this->assertTrue($this->table->hasAssociation('Registrations'));
        $this->assertTrue($this->table->hasAssociation('Weeks'));
        $this->assertTrue($this->table->hasAssociation('Matches'));
        $this->assertTrue($this->table->hasAssociation('LeagueRunners'));
        $this->assertTrue($this->table->hasAssociation('PlayerStatistics'));
    }
}
