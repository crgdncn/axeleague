<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\RoundVersionsTable;
use Cake\TestSuite\TestCase;

class RoundVersionsTableTest extends TestCase
{
    private RoundVersionsTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new RoundVersionsTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('round_versions', $this->table->getTable());
        $this->assertEquals('id', $this->table->getPrimaryKey());
    }

    public function testValidationSuccessWithRequiredFields(): void
    {
        $data = [
            'round_id' => 1,
            'version' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutRoundId(): void
    {
        $data = [
            'version' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('round_id', $entity->getErrors());
    }

    public function testValidationFailsWithoutVersion(): void
    {
        $data = [
            'round_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('version', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Rounds'));
    }
}
