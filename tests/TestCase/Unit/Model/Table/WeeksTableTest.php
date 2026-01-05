<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\WeeksTable;
use Cake\TestSuite\TestCase;

class WeeksTableTest extends TestCase
{
    private WeeksTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new WeeksTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('weeks', $this->table->getTable());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'league_id' => 1,
            'week_number' => 1,
            'scheduled_date' => '2025-01-15',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutLeagueId(): void
    {
        $data = [
            'week_number' => 1,
            'scheduled_date' => '2025-01-15',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('league_id', $entity->getErrors());
    }

    public function testValidationAllowsNullWeekNumber(): void
    {
        // week_number can be null for week-off markers
        $data = [
            'league_id' => 1,
            'scheduled_date' => '2025-01-15',
            'week_number' => null,
            'is_week_off' => true,
            'week_off_reason' => 'Test blackout',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors(), 'week_number can be null for week-offs');
    }

    public function testValidationFailsWithoutScheduledDate(): void
    {
        $data = [
            'league_id' => 1,
            'week_number' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('scheduled_date', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Leagues'));
        $this->assertTrue($this->table->hasAssociation('Matches'));
        $this->assertTrue($this->table->hasAssociation('DayLanes'));
    }
}
