<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\RoundsTable;
use Cake\TestSuite\TestCase;

class RoundsTableTest extends TestCase
{
    private RoundsTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new RoundsTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('rounds', $this->table->getTable());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'match_id' => 1,
            'round_number' => 1,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_tiebreak' => false,
            'is_complete' => false,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutMatchId(): void
    {
        $data = [
            'round_number' => 1,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_tiebreak' => false,
            'is_complete' => false,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('match_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutRoundNumber(): void
    {
        $data = [
            'match_id' => 1,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_tiebreak' => false,
            'is_complete' => false,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('round_number', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Matches'));
        $this->assertTrue($this->table->hasAssociation('Winner'));
        $this->assertTrue($this->table->hasAssociation('Throws'));
        $this->assertTrue($this->table->hasAssociation('RoundVersions'));
    }
}
