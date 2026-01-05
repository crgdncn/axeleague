<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\LeagueRunnersTable;
use Cake\TestSuite\TestCase;

class LeagueRunnersTableTest extends TestCase
{
    private LeagueRunnersTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new LeagueRunnersTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('league_runners', $this->table->getTable());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'user_id' => 1,
            'league_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutUserId(): void
    {
        $data = [
            'league_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('user_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutLeagueId(): void
    {
        $data = [
            'user_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('league_id', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Users'));
        $this->assertTrue($this->table->hasAssociation('Leagues'));
    }
}
