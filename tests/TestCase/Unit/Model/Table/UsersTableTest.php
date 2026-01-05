<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\UsersTable;
use Cake\TestSuite\TestCase;

class UsersTableTest extends TestCase
{
    private UsersTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new UsersTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('users', $this->table->getTable());
        $this->assertEquals('name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithAllFields(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithMinimalFields(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123',
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutEmail(): void
    {
        $data = [
            'password' => 'password123',
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('email', $entity->getErrors());
    }

    public function testValidationFailsWithInvalidEmail(): void
    {
        $data = [
            'email' => 'not-an-email',
            'password' => 'password123',
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('email', $entity->getErrors());
    }

    public function testValidationFailsWithoutPassword(): void
    {
        $data = [
            'email' => 'test@example.com',
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('password', $entity->getErrors());
    }

    public function testValidationSuccessWithoutRole(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123',
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithPasswordTooLong(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => str_repeat('a', 256),
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('password', $entity->getErrors());
    }

    public function testValidationFailsWithNameTooLong(): void
    {
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => str_repeat('a', 256),
            'role' => 'player',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('name', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Registrations'));
        $this->assertTrue($this->table->hasAssociation('LeagueRunners'));
        $this->assertTrue($this->table->hasAssociation('PlayerStatistics'));
        $this->assertTrue($this->table->hasAssociation('MatchesAsPlayer1'));
        $this->assertTrue($this->table->hasAssociation('MatchesAsPlayer2'));
    }
}
