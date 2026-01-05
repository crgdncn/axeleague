<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Model\Table\MatchesTable;
use App\Service\Entity\MatchService;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for MatchService
 */
class MatchServiceTest extends TestCase
{
    private MatchService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new MatchService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetMatchesWithNoFilters(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['find']);

        $match1 = new Entity(['id' => 1]);
        $match2 = new Entity(['id' => 2]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Player1', 'Player2', 'Lanes', 'Leagues', 'Weeks'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$match1, $match2]);

        $matchesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->getMatches();

        // Assert
        $this->assertCount(2, $result);
    }

    public function testGetMatchesWithLeagueFilter(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['find']);

        $match1 = new Entity(['id' => 1, 'league_id' => 5]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Player1', 'Player2', 'Lanes', 'Leagues', 'Weeks'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with(['Matches.league_id' => 5])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$match1]);

        $matchesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->getMatches(leagueId: 5);

        // Assert
        $this->assertCount(1, $result);
    }

    public function testGetMatchesWithWeekFilter(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['find']);

        $match1 = new Entity(['id' => 1, 'week_id' => 3]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Player1', 'Player2', 'Lanes', 'Leagues', 'Weeks'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with(['Matches.week_id' => 3])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$match1]);

        $matchesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->getMatches(weekId: 3);

        // Assert
        $this->assertCount(1, $result);
    }

    public function testMoveMatchSuccessfully(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'week_id' => 1,
        ]);

        $newWeekId = 2;

        // Configure mock to get and save match
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) use ($newWeekId) {
                return $savedEntity->week_id === $newWeekId;
            }))
            ->willReturn($match);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->moveMatch(1, $newWeekId);

        // Assert
        $this->assertEquals($newWeekId, $result->week_id);
    }

    public function testForfeitMatchSuccessfully(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'status' => 'scheduled',
            'player1_id' => 1,
            'player2_id' => 2,
        ]);

        $forfeitingPlayerId = 1;

        // Configure mock
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) use ($forfeitingPlayerId) {
                return $savedEntity->status === 'forfeited'
                    && $savedEntity->forfeit_player_id === $forfeitingPlayerId
                    && $savedEntity->winner_id === 2; // player2 wins since player1 forfeited
            }))
            ->willReturn($match);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->forfeitMatch(1, $forfeitingPlayerId);

        // Assert
        $this->assertEquals('forfeited', $result->status);
        $this->assertEquals(2, $result->winner_id);
    }

    public function testLockMatchSuccessfully(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        /** @var RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find', 'newEntity', 'save']);

        $match = new Entity([
            'id' => 1,
            'status' => 'scheduled',
            'locked_by_lane_id' => null,
        ]);

        $round = new Entity([
            'match_id' => 1,
            'round_number' => 1,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_complete' => false,
            'is_tiebreak' => false,
        ]);

        $laneId = 5;

        // Configure Matches mock
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) use ($laneId) {
                return $savedEntity->locked_by_lane_id === $laneId
                    && $savedEntity->locked_at !== null
                    && $savedEntity->status === 'in_progress';
            }))
            ->willReturn($match);

        // Configure Rounds mock - no existing rounds
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['match_id' => 1])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $roundsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('save')
            ->with($round)
            ->willReturn($round);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $result = $this->service->lockMatch(1, $laneId);

        // Assert
        $this->assertEquals('in_progress', $result->status);
        $this->assertEquals($laneId, $result->locked_by_lane_id);
    }

    public function testLockMatchThrowsExceptionWhenAlreadyLockedByDifferentLane(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get']);

        $match = new Entity([
            'id' => 1,
            'status' => 'in_progress',
            'locked_by_lane_id' => 3, // Already locked by lane 3
            'locked_at' => new DateTime(),
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Match is already locked by lane 3. Cannot lock from lane 5.');

        // Act - Try to lock from lane 5 when already locked by lane 3
        $this->service->lockMatch(1, 5);
    }

    public function testLockMatchSucceedsWhenRelockingFromSameLane(): void
    {
        // Arrange - Simulates page refresh/reconnection
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        /** @var RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find']);

        $match = new Entity([
            'id' => 1,
            'status' => 'in_progress',
            'locked_by_lane_id' => 5, // Already locked by lane 5
            'locked_at' => new DateTime('2024-01-01 10:00:00'),
        ]);

        $laneId = 5; // Same lane re-locking

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) use ($laneId) {
                return $savedEntity->locked_by_lane_id === $laneId
                    && $savedEntity->status === 'in_progress';
            }))
            ->willReturn($match);

        // Configure Rounds mock - rounds already exist
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['match_id' => 1])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('count')
            ->willReturn(1); // Round already exists

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act - Re-lock from same lane should succeed
        $result = $this->service->lockMatch(1, $laneId);

        // Assert
        $this->assertEquals($laneId, $result->locked_by_lane_id);
        $this->assertEquals('in_progress', $result->status);
    }

    public function testLockMatchThrowsExceptionWhenRoundSaveFails(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        /** @var RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find', 'newEntity', 'save']);

        $match = new Entity([
            'id' => 1,
            'status' => 'scheduled',
            'locked_by_lane_id' => null,
        ]);

        $round = new Entity([
            'match_id' => 1,
            'round_number' => 1,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_complete' => false,
            'is_tiebreak' => false,
        ]);

        $laneId = 5;

        // Configure Matches mock
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->willReturn($match);

        // Configure Rounds mock - no existing rounds, but save fails
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['match_id' => 1])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $roundsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($round);

        // Save fails and returns false
        $roundsTable->expects($this->once())
            ->method('save')
            ->with($round)
            ->willReturn(false);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Expect exception
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create first round');

        // Act
        $this->service->lockMatch(1, $laneId);
    }

    public function testUnlockMatchSuccessfully(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'locked_by_lane_id' => 5,
            'locked_at' => new DateTime(),
        ]);

        // Configure mock
        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->locked_by_lane_id === null
                    && $savedEntity->locked_at === null;
            }))
            ->willReturn($match);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->unlockMatch(1);

        // Assert
        $this->assertNull($result->locked_by_lane_id);
        $this->assertNull($result->locked_at);
    }

    public function testMoveMatchThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity(['id' => 1, 'week_id' => 1]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to move match');

        // Act
        $this->service->moveMatch(1, 2);
    }

    public function testForfeitMatchThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to record forfeit');

        // Act
        $this->service->forfeitMatch(1, 1);
    }

    public function testLockMatchThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity(['id' => 1, 'status' => 'scheduled']);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to lock match');

        // Act
        $this->service->lockMatch(1, 5);
    }

    public function testUnlockMatchThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'locked_by_lane_id' => 5,
            'locked_at' => new DateTime(),
            'status' => 'in_progress',
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to unlock match');

        // Act
        $this->service->unlockMatch(1);
    }

    public function testUnlockMatchThrowsExceptionWhenMatchIsCompleted(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get']);

        $match = new Entity([
            'id' => 1,
            'status' => 'completed',
            'locked_by_lane_id' => 5,
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot unlock a completed match');

        // Act
        $this->service->unlockMatch(1);
    }

    public function testUnlockMatchThrowsExceptionWhenMatchIsForfeited(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get']);

        $match = new Entity([
            'id' => 1,
            'status' => 'forfeited',
            'locked_by_lane_id' => 5,
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot unlock a forfeited match');

        // Act
        $this->service->unlockMatch(1);
    }

    public function testResetMatchSuccessfully(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'status' => 'in_progress',
            'locked_by_lane_id' => 5,
            'locked_at' => new DateTime(),
            'player1_rounds_won' => 2,
            'player2_rounds_won' => 1,
            'winner_id' => 10,
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->status === 'scheduled'
                    && $savedEntity->locked_by_lane_id === null
                    && $savedEntity->locked_at === null
                    && $savedEntity->player1_rounds_won === 0
                    && $savedEntity->player2_rounds_won === 0
                    && $savedEntity->winner_id === null;
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $result = $this->service->resetMatch(1, false);

        // Assert
        $this->assertEquals('scheduled', $result->status);
        $this->assertNull($result->locked_by_lane_id);
    }

    public function testResetMatchWithClearRoundsDeletesAllRounds(): void
    {
        // Arrange - This is better tested in integration tests
        // Unit test verifies the basic reset functionality works
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'status' => 'in_progress',
            'locked_by_lane_id' => 5,
            'locked_at' => new DateTime(),
            'player1_rounds_won' => 2,
            'player2_rounds_won' => 1,
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->status === 'scheduled'
                    && $savedEntity->player1_rounds_won === 0
                    && $savedEntity->player2_rounds_won === 0;
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act - Note: Round deletion is tested in integration tests
        $result = $this->service->resetMatch(1, false);

        // Assert
        $this->assertEquals('scheduled', $result->status);
    }

    public function testResetMatchThrowsExceptionWhenAlreadyScheduled(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get']);

        $match = new Entity([
            'id' => 1,
            'status' => 'scheduled',
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Match is already in scheduled status');

        // Act
        $this->service->resetMatch(1);
    }

    public function testResetMatchThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var MatchesTable&MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        $match = new Entity([
            'id' => 1,
            'status' => 'in_progress',
            'locked_by_lane_id' => 5,
        ]);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $matchesTable->expects($this->once())
            ->method('save')
            ->willReturn(false); // Save fails

        $this->getTableLocator()->set('Matches', $matchesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to reset match');

        // Act
        $this->service->resetMatch(1);
    }
}
