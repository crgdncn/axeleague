<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Entity\Game;
use App\Model\Table\MatchesTable;
use Cake\TestSuite\TestCase;

class MatchesTableTest extends TestCase
{
    private MatchesTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new MatchesTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('matches', $this->table->getTable());
        $this->assertEquals(Game::class, $this->table->getEntityClass());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
            'match_order' => 1,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutLeagueId(): void
    {
        $data = [
            'week_id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
            'match_order' => 1,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('league_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutWeekId(): void
    {
        $data = [
            'league_id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
            'match_order' => 1,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('week_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutPlayer1Id(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
            'player2_id' => 2,
            'match_order' => 1,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('player1_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutPlayer2Id(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
            'player1_id' => 1,
            'match_order' => 1,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('player2_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutMatchOrder(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('match_order', $entity->getErrors());
    }

    public function testValidationSuccessWithAllRequiredFields(): void
    {
        $data = [
            'league_id' => 1,
            'week_id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
            'match_order' => 1,
            'status' => 'scheduled',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Leagues'));
        $this->assertTrue($this->table->hasAssociation('Weeks'));
        $this->assertTrue($this->table->hasAssociation('Player1'));
        $this->assertTrue($this->table->hasAssociation('Player2'));
        $this->assertTrue($this->table->hasAssociation('Lanes'));
        $this->assertTrue($this->table->hasAssociation('LockedByLane'));
        $this->assertTrue($this->table->hasAssociation('Winner'));
        $this->assertTrue($this->table->hasAssociation('Rounds'));
    }
}
