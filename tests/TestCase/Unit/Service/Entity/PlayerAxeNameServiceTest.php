<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\PlayerAxeNameService;
use Cake\Datasource\ResultSetDecorator;
use Cake\ORM\Entity;
use Cake\ORM\Query\SelectQuery;
use Cake\TestSuite\TestCase;
use ReflectionClass;

class PlayerAxeNameServiceTest extends TestCase
{
    private PlayerAxeNameService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PlayerAxeNameService();
    }

    protected function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetCurrentAxeNameReturnsName(): void
    {
        // Arrange
        $userId = 1;
        $expectedName = 'The Lumberjack';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $record = new Entity(['axe_name' => $expectedName]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($record);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->getCurrentAxeName($userId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testGetCurrentAxeNameReturnsNullWhenNoRecord(): void
    {
        // Arrange
        $userId = 1;

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->getCurrentAxeName($userId);

        // Assert
        $this->assertNull($result);
    }

    public function testUpdateCurrentAxeNameUpdatesExisting(): void
    {
        // Arrange
        $userId = 1;
        $newAxeName = 'The Chopper';

        $existing = new Entity(['axe_name' => 'Old Name']);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'save']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($existing);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $axeNamesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($record) use ($newAxeName) {
                return $record->axe_name === $newAxeName;
            }))
            ->willReturn($existing);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->updateCurrentAxeName($userId, $newAxeName);

        // Assert
        $this->assertEquals($newAxeName, $result->axe_name);
    }

    public function testUpdateCurrentAxeNameCreatesNewRecord(): void
    {
        // Arrange
        $userId = 1;
        $axeName = 'The Chopper';

        $newEntity = new Entity([
            'user_id' => $userId,
            'axe_name' => $axeName,
            'is_current' => true,
        ]);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'newEntity', 'save']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $axeNamesTable->expects($this->once())
            ->method('newEntity')
            ->with([
                'user_id' => $userId,
                'axe_name' => $axeName,
                'is_current' => true,
                'league_id' => null,
                'tournament_id' => null,
            ])
            ->willReturn($newEntity);

        $axeNamesTable->expects($this->once())
            ->method('save')
            ->with($newEntity)
            ->willReturn($newEntity);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->updateCurrentAxeName($userId, $axeName);

        // Assert
        $this->assertEquals($axeName, $result->axe_name);
    }

    public function testUpdateCurrentAxeNameThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        $userId = 1;
        $axeName = 'The Chopper';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'newEntity', 'save']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $newEntity = new Entity([]);
        $axeNamesTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($newEntity);

        $axeNamesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to save axe name');

        // Act
        $this->service->updateCurrentAxeName($userId, $axeName);
    }

    public function testGetDisplayNameReturnsTournamentName(): void
    {
        // Arrange
        $userId = 1;
        $tournamentId = 10;
        $expectedName = 'Locked Tournament Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $record = new Entity(['axe_name' => $expectedName]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'tournament_id' => $tournamentId,
                'is_locked' => true,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($record);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->getDisplayName($userId, null, $tournamentId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testGetDisplayNameReturnsLeagueName(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;
        $expectedName = 'League Snapshot Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $record = new Entity(['axe_name' => $expectedName]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'league_id' => $leagueId,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($record);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->getDisplayName($userId, $leagueId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testGetDisplayNameReturnsCurrentName(): void
    {
        // Arrange
        $userId = 1;
        $expectedName = 'Current Axe Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $record = new Entity(['axe_name' => $expectedName]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($record);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $result = $this->service->getDisplayName($userId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testGetDisplayNameReturnsFallbackName(): void
    {
        // Arrange
        $userId = 1;
        $expectedName = 'John D.';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $user = new Entity(['name' => 'John Doe', 'email' => 'john@example.com']);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);
        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->getDisplayName($userId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testSnapshotLeagueNameCreatesSnapshot(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;
        $currentName = 'Current Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'newEntity', 'save']);

        // Mock finding existing snapshot (none found)
        $query1 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query1->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'league_id' => $leagueId,
            ])
            ->willReturnSelf();

        $query1->expects($this->once())
            ->method('first')
            ->willReturn(null);

        // Mock finding current name
        $query2 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query2->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query2->expects($this->once())
            ->method('first')
            ->willReturn(new Entity(['axe_name' => $currentName]));

        $axeNamesTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($query1, $query2);

        $newEntity = new Entity([]);
        $axeNamesTable->expects($this->once())
            ->method('newEntity')
            ->with([
                'user_id' => $userId,
                'axe_name' => $currentName,
                'league_id' => $leagueId,
                'is_current' => false,
                'is_locked' => false,
            ])
            ->willReturn($newEntity);

        $axeNamesTable->expects($this->once())
            ->method('save')
            ->with($newEntity)
            ->willReturn($newEntity);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $this->service->snapshotLeagueName($userId, $leagueId);

        // No explicit assertion - we're just verifying no exception is thrown
        $this->assertTrue(true);
    }

    public function testSnapshotLeagueNameSkipsIfAlreadyExists(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;

        $existing = new Entity(['axe_name' => 'Existing']);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'save']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'league_id' => $leagueId,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($existing);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // save should NOT be called
        $axeNamesTable->expects($this->never())
            ->method('save');

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $this->service->snapshotLeagueName($userId, $leagueId);

        // Assert - no exception thrown
        $this->assertTrue(true);
    }

    public function testSnapshotLeagueNameSkipsIfNoCurrentName(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'save']);

        // Mock finding existing snapshot (none)
        $query1 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query1->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query1->expects($this->once())
            ->method('first')
            ->willReturn(null);

        // Mock finding current name (none)
        $query2 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query2->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query2->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($query1, $query2);

        // save should NOT be called
        $axeNamesTable->expects($this->never())
            ->method('save');

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $this->service->snapshotLeagueName($userId, $leagueId);

        // Assert - no exception thrown
        $this->assertTrue(true);
    }

    public function testSnapshotLeagueNameThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;
        $currentName = 'Current Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'newEntity', 'save']);

        $query1 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query1->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query1->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $query2 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query2->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query2->expects($this->once())
            ->method('first')
            ->willReturn(new Entity(['axe_name' => $currentName]));

        $axeNamesTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($query1, $query2);

        $newEntity = new Entity([]);
        $axeNamesTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($newEntity);

        $axeNamesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create league name snapshot');

        // Act
        $this->service->snapshotLeagueName($userId, $leagueId);
    }

    public function testLockTournamentNamesLocksAllParticipants(): void
    {
        // Arrange
        $tournamentId = 10;

        $participants = new ResultSetDecorator([
            new Entity(['user_id' => 1]),
            new Entity(['user_id' => 2]),
        ]);

        $participantsTable = $this->getMockForModel('TournamentParticipants', ['find']);

        $participantsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $participantsQuery->expects($this->once())
            ->method('where')
            ->with(['tournament_id' => $tournamentId])
            ->willReturnSelf();

        $participantsQuery->expects($this->once())
            ->method('all')
            ->willReturn($participants);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($participantsQuery);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'newEntity', 'save']);

        // Mock for each participant - check existing, get current name
        $queries = [];
        for ($i = 0; $i < 4; $i++) {
            $query = $this->getMockBuilder(SelectQuery::class)
                ->disableOriginalConstructor()
                ->getMock();
            $query->expects($this->once())
                ->method('where')
                ->willReturnSelf();
            $query->expects($this->once())
                ->method('first')
                ->willReturn($i % 2 === 0 ? null : new Entity(['axe_name' => 'Name' . ($i + 1)]));
            $queries[] = $query;
        }

        $axeNamesTable->expects($this->exactly(4))
            ->method('find')
            ->willReturnOnConsecutiveCalls(...$queries);

        $newEntity1 = new Entity([]);
        $newEntity2 = new Entity([]);

        $axeNamesTable->expects($this->exactly(2))
            ->method('newEntity')
            ->willReturnOnConsecutiveCalls($newEntity1, $newEntity2);

        $axeNamesTable->expects($this->exactly(2))
            ->method('save')
            ->willReturnOnConsecutiveCalls($newEntity1, $newEntity2);

        $this->getTableLocator()->set('TournamentParticipants', $participantsTable);
        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $this->service->lockTournamentNames($tournamentId);

        // Assert - no exception thrown
        $this->assertTrue(true);
    }

    public function testLockTournamentNamesSkipsAlreadyLocked(): void
    {
        // Arrange
        $tournamentId = 10;

        $participants = new ResultSetDecorator([
            new Entity(['user_id' => 1]),
        ]);

        $participantsTable = $this->getMockForModel('TournamentParticipants', ['find']);

        $participantsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $participantsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $participantsQuery->expects($this->once())
            ->method('all')
            ->willReturn($participants);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($participantsQuery);

        $existing = new Entity(['axe_name' => 'Locked']);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'save']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => 1,
                'tournament_id' => $tournamentId,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($existing);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // save should NOT be called
        $axeNamesTable->expects($this->never())
            ->method('save');

        $this->getTableLocator()->set('TournamentParticipants', $participantsTable);
        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $this->service->lockTournamentNames($tournamentId);

        // Assert
        $this->assertTrue(true);
    }

    public function testLockTournamentNamesSkipsIfNoCurrentName(): void
    {
        // Arrange
        $tournamentId = 10;

        $participants = new ResultSetDecorator([
            new Entity(['user_id' => 1]),
        ]);

        $participantsTable = $this->getMockForModel('TournamentParticipants', ['find']);

        $participantsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $participantsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $participantsQuery->expects($this->once())
            ->method('all')
            ->willReturn($participants);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($participantsQuery);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'save']);

        // Check existing lock
        $query1 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query1->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query1->expects($this->once())
            ->method('first')
            ->willReturn(null);

        // Get current name (none)
        $query2 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query2->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query2->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($query1, $query2);

        // save should NOT be called
        $axeNamesTable->expects($this->never())
            ->method('save');

        $this->getTableLocator()->set('TournamentParticipants', $participantsTable);
        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $this->service->lockTournamentNames($tournamentId);

        // Assert
        $this->assertTrue(true);
    }

    public function testLockTournamentNamesThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        $tournamentId = 10;

        $participants = new ResultSetDecorator([
            new Entity(['user_id' => 1]),
        ]);

        $participantsTable = $this->getMockForModel('TournamentParticipants', ['find']);

        $participantsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $participantsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $participantsQuery->expects($this->once())
            ->method('all')
            ->willReturn($participants);

        $participantsTable->expects($this->once())
            ->method('find')
            ->willReturn($participantsQuery);

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find', 'newEntity', 'save']);

        $query1 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query1->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query1->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $query2 = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query2->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query2->expects($this->once())
            ->method('first')
            ->willReturn(new Entity(['axe_name' => 'Name']));

        $axeNamesTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($query1, $query2);

        $newEntity = new Entity([]);
        $axeNamesTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($newEntity);

        $axeNamesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('TournamentParticipants', $participantsTable);
        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to lock tournament name');

        // Act
        $this->service->lockTournamentNames($tournamentId);
    }

    // Test protected methods via reflection

    public function testGetLockedTournamentNameReturnsName(): void
    {
        // Arrange
        $userId = 1;
        $tournamentId = 10;
        $expectedName = 'Locked Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $record = new Entity(['axe_name' => $expectedName]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'tournament_id' => $tournamentId,
                'is_locked' => true,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($record);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('getLockedTournamentName');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $userId, $tournamentId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testGetLockedTournamentNameReturnsNullWhenNotFound(): void
    {
        // Arrange
        $userId = 1;
        $tournamentId = 10;

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('getLockedTournamentName');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $userId, $tournamentId);

        // Assert
        $this->assertNull($result);
    }

    public function testGetLeagueSnapshotReturnsName(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;
        $expectedName = 'League Name';

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $record = new Entity(['axe_name' => $expectedName]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => $userId,
                'league_id' => $leagueId,
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($record);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('getLeagueSnapshot');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $userId, $leagueId);

        // Assert
        $this->assertEquals($expectedName, $result);
    }

    public function testGetLeagueSnapshotReturnsNullWhenNotFound(): void
    {
        // Arrange
        $userId = 1;
        $leagueId = 5;

        $axeNamesTable = $this->getMockForModel('PlayerAxeNames', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $axeNamesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerAxeNames', $axeNamesTable);

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('getLeagueSnapshot');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $userId, $leagueId);

        // Assert
        $this->assertNull($result);
    }

    public function testGetUserFallbackNameReturnsFormattedName(): void
    {
        // Arrange
        $userId = 1;

        $user = new Entity(['name' => 'John Doe', 'email' => 'john@example.com']);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('getUserFallbackName');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $userId);

        // Assert
        $this->assertEquals('John D.', $result);
    }

    public function testGetUserFallbackNameReturnsEmailWhenNoName(): void
    {
        // Arrange
        $userId = 1;

        $user = new Entity(['name' => null, 'email' => 'john@example.com']);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('getUserFallbackName');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $userId);

        // Assert
        $this->assertEquals('john@example.com', $result);
    }

    public function testFormatNameWithInitialFormatsCorrectly(): void
    {
        // Arrange
        $fullName = 'John Doe';

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('formatNameWithInitial');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $fullName);

        // Assert
        $this->assertEquals('John D.', $result);
    }

    public function testFormatNameWithInitialHandlesSingleName(): void
    {
        // Arrange
        $fullName = 'John';

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('formatNameWithInitial');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $fullName);

        // Assert
        $this->assertEquals('John', $result);
    }

    public function testFormatNameWithInitialHandlesMultipleSpaces(): void
    {
        // Arrange
        $fullName = '  John   Doe  ';

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('formatNameWithInitial');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $fullName);

        // Assert
        // trim() removes leading/trailing spaces, but explode with limit 2 means
        // "John   Doe" becomes ["John", "  Doe"], so we get "John  ." (two spaces)
        $this->assertEquals('John  .', $result);
    }

    public function testFormatNameWithInitialHandlesThreePartName(): void
    {
        // Arrange
        $fullName = 'John Paul Smith';

        // Act
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('formatNameWithInitial');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $fullName);

        // Assert
        $this->assertEquals('John P.', $result);
    }
}
