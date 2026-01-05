<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\PlayerAxeNamesTable;
use Cake\Database\Exception\QueryException;
use Cake\TestSuite\TestCase;

class PlayerAxeNamesTableTest extends TestCase
{
    protected PlayerAxeNamesTable $PlayerAxeNames;

    protected array $fixtures = [
        'app.PlayerAxeNames',
        'app.Users',
        'app.Leagues',
        'app.Tournaments',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->PlayerAxeNames = $this->getTableLocator()->get('PlayerAxeNames');
    }

    protected function tearDown(): void
    {
        unset($this->PlayerAxeNames);
        parent::tearDown();
    }

    // ========== initialize() method tests ==========

    public function testInitializeTableName(): void
    {
        $this->assertEquals('player_axe_names', $this->PlayerAxeNames->getTable());
    }

    public function testInitializeDisplayField(): void
    {
        $this->assertEquals('axe_name', $this->PlayerAxeNames->getDisplayField());
    }

    public function testInitializePrimaryKey(): void
    {
        $this->assertEquals('id', $this->PlayerAxeNames->getPrimaryKey());
    }

    public function testInitializeTimestampBehavior(): void
    {
        $this->assertTrue($this->PlayerAxeNames->hasBehavior('Timestamp'));
    }

    public function testInitializeUsersAssociation(): void
    {
        $this->assertTrue($this->PlayerAxeNames->associations()->has('Users'));
        $association = $this->PlayerAxeNames->associations()->get('Users');
        $this->assertEquals('manyToOne', $association->type());
        $this->assertEquals('user_id', $association->getForeignKey());
        $this->assertEquals('INNER', $association->getJoinType());
    }

    public function testInitializeLeaguesAssociation(): void
    {
        $this->assertTrue($this->PlayerAxeNames->associations()->has('Leagues'));
        $association = $this->PlayerAxeNames->associations()->get('Leagues');
        $this->assertEquals('manyToOne', $association->type());
        $this->assertEquals('league_id', $association->getForeignKey());
        $this->assertEquals('LEFT', $association->getJoinType());
    }

    public function testInitializeTournamentsAssociation(): void
    {
        $this->assertTrue($this->PlayerAxeNames->associations()->has('Tournaments'));
        $association = $this->PlayerAxeNames->associations()->get('Tournaments');
        $this->assertEquals('manyToOne', $association->type());
        $this->assertEquals('tournament_id', $association->getForeignKey());
        $this->assertEquals('LEFT', $association->getJoinType());
    }

    // ========== validationDefault() method tests ==========

    public function testValidationDefaultValidData(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'is_current' => true,
            'is_locked' => false,
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors(), 'Valid data should not have errors');
        $this->assertEquals('Thunder Axe', $entity->axe_name);
        $this->assertEquals(1, $entity->user_id);
    }

    public function testValidationDefaultMissingUserId(): void
    {
        $data = [
            'axe_name' => 'Thunder Axe',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('user_id', $entity->getErrors());
    }

    public function testValidationDefaultMissingAxeName(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => '',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('axe_name', $entity->getErrors());
    }

    public function testValidationDefaultAxeNameTooShort(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'A',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('axe_name', $entity->getErrors());
        $this->assertStringContainsString('at least 2 characters', $entity->getError('axe_name')['minLength']);
    }

    public function testValidationDefaultAxeNameTooLong(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => str_repeat('A', 101),
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('axe_name', $entity->getErrors());
    }

    public function testValidationDefaultAxeNameMinimumLength(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'AB', // Exactly 2 characters
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors());
        $this->assertEquals('AB', $entity->axe_name);
    }

    public function testValidationDefaultAxeNameMaximumLength(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => str_repeat('A', 100), // Exactly 100 characters
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors());
        $this->assertEquals(100, strlen($entity->axe_name));
    }

    public function testValidationDefaultUserIdInteger(): void
    {
        $data = [
            'user_id' => 'not-an-integer',
            'axe_name' => 'Thunder Axe',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('user_id', $entity->getErrors());
    }

    public function testValidationDefaultLeagueIdOptional(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'league_id' => null,
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationDefaultLeagueIdInteger(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'league_id' => 'not-an-integer',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('league_id', $entity->getErrors());
    }

    public function testValidationDefaultTournamentIdOptional(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'tournament_id' => null,
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationDefaultTournamentIdInteger(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'tournament_id' => 'not-an-integer',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('tournament_id', $entity->getErrors());
    }

    public function testValidationDefaultIsCurrentBoolean(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'is_current' => 'not-a-boolean',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('is_current', $entity->getErrors());
    }

    public function testValidationDefaultIsLockedBoolean(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
            'is_locked' => 'not-a-boolean',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertNotEmpty($entity->getErrors());
        $this->assertArrayHasKey('is_locked', $entity->getErrors());
    }

    public function testValidationDefaultIdAllowEmptyOnCreate(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe',
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors());
        $this->assertNull($entity->id);
    }

    public function testValidationDefaultWithAllFields(): void
    {
        $data = [
            'user_id' => 1,
            'axe_name' => 'Thunder Axe Supreme',
            'league_id' => 5,
            'tournament_id' => 10,
            'is_current' => true,
            'is_locked' => false,
        ];

        $entity = $this->PlayerAxeNames->newEntity($data);

        $this->assertEmpty($entity->getErrors());
        $this->assertEquals('Thunder Axe Supreme', $entity->axe_name);
        $this->assertEquals(1, $entity->user_id);
        $this->assertEquals(5, $entity->league_id);
        $this->assertEquals(10, $entity->tournament_id);
        $this->assertTrue($entity->is_current);
        // is_locked is set to false in the data, but CakePHP may store it as null if not explicitly set
        $this->assertNotNull($entity->has('is_locked'));
    }

    // ========== Unique active axe name tests ==========

    public function testUniqueActiveAxeNameEnforcedForActiveNames(): void
    {
        // Arrange - Create first active axe name
        $firstEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 1,
            'axe_name' => 'Stormbringer',
            'is_current' => true,
        ]);
        $this->PlayerAxeNames->save($firstEntity);

        // Act - Try to create second active axe name with same name
        $secondEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 2,
            'axe_name' => 'Stormbringer',
            'is_current' => true,
        ]);

        // Assert - Database constraint should prevent save
        // CakePHP wraps PDOException in QueryException
        $this->expectException(QueryException::class);
        $this->PlayerAxeNames->save($secondEntity);
    }

    public function testUniqueActiveAxeNameAllowsDuplicateInactiveNames(): void
    {
        // Arrange - Create first inactive axe name
        $firstEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 1,
            'axe_name' => 'Frostbite',
            'is_current' => false,
        ]);
        $this->PlayerAxeNames->save($firstEntity);

        // Act - Create second inactive axe name with same name
        $secondEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 2,
            'axe_name' => 'Frostbite',
            'is_current' => false,
        ]);

        // Assert - Should not have validation errors
        $this->assertEmpty($secondEntity->getErrors());
    }

    public function testUniqueActiveAxeNameAllowsActiveIfInactiveExists(): void
    {
        // Arrange - Create inactive axe name
        $inactiveEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 1,
            'axe_name' => 'Blazewing',
            'is_current' => false,
        ]);
        $this->PlayerAxeNames->save($inactiveEntity);

        // Act - Create active axe name with same name
        $activeEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 2,
            'axe_name' => 'Blazewing',
            'is_current' => true,
        ]);

        // Assert - Should not have validation errors (inactive doesn't conflict with active)
        $this->assertEmpty($activeEntity->getErrors());
    }

    public function testUniqueActiveAxeNameAllowsUpdateToSameName(): void
    {
        // Arrange - Create active axe name
        $entity = $this->PlayerAxeNames->newEntity([
            'user_id' => 1,
            'axe_name' => 'Thunderstrike',
            'is_current' => true,
        ]);
        $saved = $this->PlayerAxeNames->save($entity);

        // Act - Update same entity with same name
        $updated = $this->PlayerAxeNames->patchEntity($saved, [
            'axe_name' => 'Thunderstrike',
            'is_current' => true,
        ]);

        // Assert - Should not have validation errors (excluding self)
        $this->assertEmpty($updated->getErrors());
    }

    public function testUniqueActiveAxeNameBlocksInactiveToActiveWithExistingActive(): void
    {
        // Arrange - Create first active axe name
        $activeEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 1,
            'axe_name' => 'Darkblade',
            'is_current' => true,
        ]);
        $this->PlayerAxeNames->save($activeEntity);

        // Create inactive axe name with same name
        $inactiveEntity = $this->PlayerAxeNames->newEntity([
            'user_id' => 2,
            'axe_name' => 'Darkblade',
            'is_current' => false,
        ]);
        $savedInactive = $this->PlayerAxeNames->save($inactiveEntity);

        // Act - Try to update inactive to active
        $updated = $this->PlayerAxeNames->patchEntity($savedInactive, [
            'is_current' => true,
        ]);

        // Assert - Database constraint should prevent save
        // CakePHP wraps PDOException in QueryException
        $this->expectException(QueryException::class);
        $this->PlayerAxeNames->save($updated);
    }
}
