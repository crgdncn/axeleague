<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\ScoringService;
use Cake\TestSuite\TestCase;
use ReflectionClass;

/**
 * Unit tests for ScoringService
 *
 * Tests the scoring calculation logic in isolation using reflection
 * Complex database operations are tested in integration tests
 */
class ScoringServiceTest extends TestCase
{
    private ScoringService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new ScoringService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testCalculatePointsForBullseye(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('bullseye', false, $ruleset);

        // Assert
        $this->assertEquals(6, $points);
    }

    public function testCalculatePointsForMiddleRing(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('middle', false, $ruleset);

        // Assert
        $this->assertEquals(4, $points);
    }

    public function testCalculatePointsForOuterRing(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('outer', false, $ruleset);

        // Assert
        $this->assertEquals(2, $points);
    }

    public function testCalculatePointsForClutchOuter(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('clutch_outer', true, $ruleset);

        // Assert
        $this->assertEquals(7, $points);
    }

    public function testCalculatePointsForClutchInner(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('clutch_inner', true, $ruleset);

        // Assert
        $this->assertEquals(10, $points);
    }

    public function testCalculatePointsForClutchAttemptMissReturnsZero(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act - hitting outer ring on clutch attempt = miss
        $points = $this->invokeCalculatePoints('outer', true, $ruleset);

        // Assert
        $this->assertEquals(0, $points);
    }

    public function testCalculatePointsForMissReturnsZero(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('miss', false, $ruleset);

        // Assert
        $this->assertEquals(0, $points);
    }

    public function testCalculatePointsForDropReturnsZero(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ];

        // Act
        $points = $this->invokeCalculatePoints('drop', false, $ruleset);

        // Assert
        $this->assertEquals(0, $points);
    }

    public function testCalculatePointsWithLineScoringDisabled(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => false,
        ];

        // Act
        $blackRedPoints = $this->invokeCalculatePoints('black_red_line', false, $ruleset);
        $redBluePoints = $this->invokeCalculatePoints('red_blue_line', false, $ruleset);

        // Assert
        $this->assertEquals(0, $blackRedPoints);
        $this->assertEquals(0, $redBluePoints);
    }

    public function testUpdateRoundScoresCalculatesPlayerScores(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save']);

        /** @var \App\Model\Table\ThrowsTable&\PHPUnit\Framework\MockObject\MockObject $throwsTable */
        $throwsTable = $this->getMockForModel('Throws', ['find']);

        $match = new \Cake\ORM\Entity(['player1_id' => 1, 'player2_id' => 2]);
        $round = new \Cake\ORM\Entity(['id' => 1, 'player1_score' => 0, 'player2_score' => 0]);
        $round->match = $match;

        // Mock player 1 score query
        $player1Query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $player1Result = new \Cake\ORM\Entity(['total' => 15]);

        $player1Query->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $player1Query->expects($this->once())
            ->method('select')
            ->willReturnSelf();
        $player1Query->expects($this->once())
            ->method('first')
            ->willReturn($player1Result);

        // Mock player 2 score query
        $player2Query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $player2Result = new \Cake\ORM\Entity(['total' => 12]);

        $player2Query->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $player2Query->expects($this->once())
            ->method('select')
            ->willReturnSelf();
        $player2Query->expects($this->once())
            ->method('first')
            ->willReturn($player2Result);

        // Mock func query for both players
        $funcQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedRound) {
                return $savedRound->player1_score === 15
                    && $savedRound->player2_score === 12;
            }))
            ->willReturn($round);

        // find() is called 4 times: main query + func() query for each player
        $throwsTable->expects($this->atLeast(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($player1Query, $funcQuery, $player2Query, $funcQuery);

        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('Throws', $throwsTable);

        // Act
        $this->invokeUpdateRoundScores(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testCompleteRoundDeterminesWinnerAndUpdatesMatch(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save', 'find', 'newEntity']);

        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['save']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 0,
            'player2_rounds_won' => 0,
        ]);

        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'match_id' => 1,
            'round_number' => 1,
            'player1_score' => 25,
            'player2_score' => 18,
            'is_complete' => false,
            'winner_id' => null,
        ]);
        $round->match = $match;

        $nextRound = new \Cake\ORM\Entity([
            'match_id' => 1,
            'round_number' => 2,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_complete' => false,
            'is_tiebreak' => false,
        ]);

        // Mock completed rounds query
        $completedRoundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $completedRounds = [
            new \Cake\ORM\Entity(['winner_id' => 10]), // Player 1 won
        ];

        $completedRoundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $completedRoundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn($completedRounds);

        // Mock check for existing next round
        $existingNextRoundQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $existingNextRoundQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $existingNextRoundQuery->expects($this->once())
            ->method('first')
            ->willReturn(null); // No existing round 2

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        // find() called twice: once for completed rounds, once for checking next round
        $roundsTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($completedRoundsQuery, $existingNextRoundQuery);

        $roundsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($nextRound);

        // save() called twice: once for completing current round, once for creating next round
        $roundsTable->expects($this->exactly(2))
            ->method('save')
            ->willReturnOnConsecutiveCalls($round, $nextRound);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                return $savedMatch->player1_rounds_won === 1
                    && $savedMatch->player2_rounds_won === 0;
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $this->invokeCompleteRound(1);

        // Assert - verified via callbacks
        $this->assertTrue(true);
    }

    public function testCompleteRoundMarksMatchAsCompletedWhenPlayerWinsTwoRounds(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save', 'find']);

        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['save']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 1,
            'player2_rounds_won' => 0,
            'status' => 'in_progress',
        ]);

        $round = new \Cake\ORM\Entity([
            'id' => 2,
            'player1_score' => 30,
            'player2_score' => 15,
            'is_complete' => false,
            'winner_id' => null,
        ]);
        $round->match = $match;

        // Mock completed rounds query - player 1 won both previous rounds
        $roundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $completedRounds = [
            new \Cake\ORM\Entity(['winner_id' => 10]), // Round 1: Player 1 won
            new \Cake\ORM\Entity(['winner_id' => 10]), // Round 2: Player 1 won
        ];

        $roundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $roundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn($completedRounds);

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(2, $this->anything())
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($roundsQuery);

        $roundsTable->expects($this->once())
            ->method('save')
            ->willReturn($round);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                return $savedMatch->player1_rounds_won === 2
                    && $savedMatch->winner_id === 10
                    && $savedMatch->status === 'completed';
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $this->invokeCompleteRound(2);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    /**
     * Helper method to invoke the protected calculatePoints method using reflection
     */
    private function invokeCalculatePoints(string $targetZone, bool $isClutch, object $ruleset): int
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('calculatePoints');
        $method->setAccessible(true);

        return $method->invoke($this->service, $targetZone, $isClutch, $ruleset);
    }

    /**
     * Helper method to invoke the protected updateRoundScores method using reflection
     */
    private function invokeUpdateRoundScores(int $roundId): void
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('updateRoundScores');
        $method->setAccessible(true);

        $method->invoke($this->service, $roundId);
    }

    /**
     * Helper method to invoke the protected completeRound method using reflection
     */
    private function invokeCompleteRound(int $roundId): void
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('completeRound');
        $method->setAccessible(true);

        $method->invoke($this->service, $roundId);
    }

    public function testCompleteRoundCreatesNextRoundWhenMatchNotFinished(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save', 'find', 'newEntity']);

        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['save']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 0,
            'player2_rounds_won' => 0,
        ]);

        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'match_id' => 1,
            'round_number' => 1,
            'player1_score' => 25,
            'player2_score' => 18,
            'is_complete' => false,
            'winner_id' => null,
        ]);
        $round->match = $match;

        $nextRound = new \Cake\ORM\Entity([
            'match_id' => 1,
            'round_number' => 2,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_complete' => false,
            'is_tiebreak' => false,
        ]);

        // Mock completed rounds query
        $completedRoundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $completedRoundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $completedRoundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn([
                new \Cake\ORM\Entity(['winner_id' => 10]), // Player 1 won round 1
            ]);

        // Mock check for existing next round
        $existingNextRoundQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $existingNextRoundQuery->expects($this->once())
            ->method('where')
            ->with(['match_id' => 1, 'round_number' => 2])
            ->willReturnSelf();
        $existingNextRoundQuery->expects($this->once())
            ->method('first')
            ->willReturn(null); // No existing round 2

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        // find() called twice: once for completed rounds, once for checking existing next round
        $roundsTable->expects($this->exactly(2))
            ->method('find')
            ->willReturnOnConsecutiveCalls($completedRoundsQuery, $existingNextRoundQuery);

        $roundsTable->expects($this->once())
            ->method('newEntity')
            ->with([
                'match_id' => 1,
                'round_number' => 2,
                'player1_score' => 0,
                'player2_score' => 0,
                'is_complete' => false,
                'is_tiebreak' => false,
            ])
            ->willReturn($nextRound);

        // save() called twice: once for completing current round, once for creating next round
        $roundsTable->expects($this->exactly(2))
            ->method('save')
            ->willReturnOnConsecutiveCalls($round, $nextRound);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                return $savedMatch->player1_rounds_won === 1
                    && $savedMatch->player2_rounds_won === 0;
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $this->invokeCompleteRound(1);

        // Assert - verified via mock expectations
        $this->assertTrue(true);
    }

    public function testCompleteRoundDoesNotCreateRound4(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save', 'find']);

        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['save']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 1,
            'player2_rounds_won' => 1,
        ]);

        $round = new \Cake\ORM\Entity([
            'id' => 3,
            'match_id' => 1,
            'round_number' => 3,
            'player1_score' => 25,
            'player2_score' => 18,
            'is_complete' => false,
            'winner_id' => null,
        ]);
        $round->match = $match;

        // Mock completed rounds query
        $completedRoundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $completedRoundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $completedRoundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn([
                new \Cake\ORM\Entity(['winner_id' => 10]), // Round 1: Player 1
                new \Cake\ORM\Entity(['winner_id' => 20]), // Round 2: Player 2
                new \Cake\ORM\Entity(['winner_id' => 10]), // Round 3: Player 1 wins
            ]);

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(3, $this->anything())
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($completedRoundsQuery);

        // save() called once for completing current round, NO save for creating next round
        $roundsTable->expects($this->once())
            ->method('save')
            ->willReturn($round);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                // Player 1 should win with 2 rounds
                return $savedMatch->player1_rounds_won === 2
                    && $savedMatch->player2_rounds_won === 1
                    && $savedMatch->winner_id === 10
                    && $savedMatch->status === 'completed';
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('Matches', $matchesTable);

        // Act
        $this->invokeCompleteRound(3);

        // Assert - verified via mock expectations (no 4th round created)
        $this->assertTrue(true);
    }

    public function testRecordThrowThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get']);

        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find', 'save']);

        /** @var \App\Model\Table\ThrowsTable&\PHPUnit\Framework\MockObject\MockObject $throwsTable */
        $throwsTable = $this->getMockForModel('Throws', ['find', 'newEntity', 'save']);

        $ruleset = new \Cake\ORM\Entity([
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
        ]);

        $league = new \Cake\ORM\Entity(['id' => 1]);
        $league->ruleset = $ruleset;

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
        ]);
        $match->league = $league;

        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'match_id' => 1,
            'round_number' => 1,
        ]);

        $throw = new \Cake\ORM\Entity([
            'round_id' => 1,
            'player_id' => 10,
            'throw_number' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'points' => 6,
        ]);

        // Mock round find query
        $roundQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $roundQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $roundQuery->expects($this->once())
            ->method('first')
            ->willReturn($round);

        // Mock throw count query
        $throwCountQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $throwCountQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $throwCountQuery->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($match);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($roundQuery);

        $throwsTable->expects($this->once())
            ->method('find')
            ->willReturn($throwCountQuery);

        $throwsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($throw);

        // Mock save to return false (failure)
        $throwsTable->expects($this->once())
            ->method('save')
            ->with($throw)
            ->willReturn(false);

        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('Throws', $throwsTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to record throw');

        // Act
        $this->service->recordThrow(1, 10, 'bullseye', false, 1);
    }
}
