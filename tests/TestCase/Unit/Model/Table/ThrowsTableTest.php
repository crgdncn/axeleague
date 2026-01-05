<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\ThrowsTable;
use Cake\TestSuite\TestCase;

class ThrowsTableTest extends TestCase
{
    private ThrowsTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new ThrowsTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('throws', $this->table->getTable());
        $this->assertEquals('App\Model\Entity\Turn', $this->table->getEntityClass());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'round_id' => 1,
            'player_id' => 1,
            'throw_number' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'points' => 6,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutRoundId(): void
    {
        $data = [
            'player_id' => 1,
            'throw_number' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'points' => 6,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('round_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutPlayerId(): void
    {
        $data = [
            'round_id' => 1,
            'throw_number' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'points' => 6,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('player_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutThrowNumber(): void
    {
        $data = [
            'round_id' => 1,
            'player_id' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'points' => 6,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('throw_number', $entity->getErrors());
    }

    public function testValidationFailsWithoutTargetZone(): void
    {
        $data = [
            'round_id' => 1,
            'player_id' => 1,
            'throw_number' => 1,
            'is_clutch_attempt' => false,
            'points' => 6,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('target_zone', $entity->getErrors());
    }

    public function testValidationFailsWithoutPoints(): void
    {
        $data = [
            'round_id' => 1,
            'player_id' => 1,
            'throw_number' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('points', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Rounds'));
        $this->assertTrue($this->table->hasAssociation('Players'));
    }
}
