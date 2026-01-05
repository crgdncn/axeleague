<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\ThrowService;
use Cake\TestSuite\TestCase;
use ReflectionClass;

/**
 * Unit tests for ThrowService
 *
 * Tests the scoring calculation logic in isolation using reflection
 * Complex database operations are tested in integration tests
 */
class ThrowServiceTest extends TestCase
{
    private ThrowService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new ThrowService();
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
        ];

        // Act - hitting outer ring on clutch attempt = miss
        $points = $this->invokeCalculatePoints('outer', true, $ruleset);

        // Assert
        $this->assertEquals(0, $points);
    }

    public function testCalculatePointsForBlackRedLine(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
        ];

        // Act
        $points = $this->invokeCalculatePoints('black_red_line', false, $ruleset);

        // Assert
        $this->assertEquals(3, $points);
    }

    public function testCalculatePointsForRedBlueLine(): void
    {
        // Arrange
        $ruleset = (object) [
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
        ];

        // Act
        $points = $this->invokeCalculatePoints('red_blue_line', false, $ruleset);

        // Assert
        $this->assertEquals(5, $points);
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
        ];

        // Act
        $blackRedPoints = $this->invokeCalculatePoints('black_red_line', false, $ruleset);
        $redBluePoints = $this->invokeCalculatePoints('red_blue_line', false, $ruleset);

        // Assert
        $this->assertEquals(0, $blackRedPoints);
        $this->assertEquals(0, $redBluePoints);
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
            'black_red_line_points' => 3,
            'red_blue_line_points' => 5,
        ];

        // Act
        $points = $this->invokeCalculatePoints('miss', false, $ruleset);

        // Assert
        $this->assertEquals(0, $points);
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

        $player1Result = new \Cake\ORM\Entity(['total' => 20]);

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

        $player2Result = new \Cake\ORM\Entity(['total' => 18]);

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
                return $savedRound->player1_score === 20
                    && $savedRound->player2_score === 18;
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

    public function testRecalculateRoundWinnerSetsWinnerBasedOnScores(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save']);

        $match = new \Cake\ORM\Entity(['player1_id' => 10, 'player2_id' => 20]);
        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_score' => 25,
            'player2_score' => 18,
            'winner_id' => null,
        ]);
        $round->match = $match;

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedRound) {
                return $savedRound->winner_id === 10; // Player 1 wins
            }))
            ->willReturn($round);

        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $this->invokeRecalculateRoundWinner(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testRecalculateRoundWinnerHandlesTie(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save']);

        $match = new \Cake\ORM\Entity(['player1_id' => 10, 'player2_id' => 20]);
        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_score' => 20,
            'player2_score' => 20,
            'winner_id' => 10,
        ]);
        $round->match = $match;

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedRound) {
                return $savedRound->winner_id === null; // Tie
            }))
            ->willReturn($round);

        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $this->invokeRecalculateRoundWinner(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testRecalculateRoundWinnerSetsPlayer2AsWinner(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save']);

        $match = new \Cake\ORM\Entity(['player1_id' => 10, 'player2_id' => 20]);
        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_score' => 15,
            'player2_score' => 22,
            'winner_id' => null,
        ]);
        $round->match = $match;

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedRound) {
                return $savedRound->winner_id === 20; // Player 2 wins
            }))
            ->willReturn($round);

        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $this->invokeRecalculateRoundWinner(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testRecalculateMatchWinnerCountsRoundWins(): void
    {
        // Arrange
        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 0,
            'player2_rounds_won' => 0,
        ]);

        // Mock rounds query
        $roundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $rounds = [
            new \Cake\ORM\Entity(['winner_id' => 10]), // Player 1 won round 1
            new \Cake\ORM\Entity(['winner_id' => 20]), // Player 2 won round 2
        ];

        $roundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $roundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn($rounds);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($roundsQuery);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                return $savedMatch->player1_rounds_won === 1
                    && $savedMatch->player2_rounds_won === 1;
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $this->invokeRecalculateMatchWinner(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testRecalculateMatchWinnerMarksMatchAsCompletedWhenPlayer2WinsTwoRounds(): void
    {
        // Arrange
        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 0,
            'player2_rounds_won' => 0,
            'status' => 'in_progress',
        ]);

        // Mock rounds query - player 2 won 2 rounds
        $roundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $rounds = [
            new \Cake\ORM\Entity(['winner_id' => 20]), // Player 2 won round 1
            new \Cake\ORM\Entity(['winner_id' => 20]), // Player 2 won round 2
        ];

        $roundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $roundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn($rounds);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($roundsQuery);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                return $savedMatch->player2_rounds_won === 2
                    && $savedMatch->winner_id === 20
                    && $savedMatch->status === 'completed';
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $this->invokeRecalculateMatchWinner(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testRecalculateMatchWinnerMarksMatchAsCompletedWhenPlayer1WinsTwoRounds(): void
    {
        // Arrange
        /** @var \App\Model\Table\MatchesTable&\PHPUnit\Framework\MockObject\MockObject $matchesTable */
        $matchesTable = $this->getMockForModel('Matches', ['get', 'save']);

        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['find']);

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'player1_id' => 10,
            'player2_id' => 20,
            'player1_rounds_won' => 0,
            'player2_rounds_won' => 0,
            'status' => 'in_progress',
        ]);

        // Mock rounds query - player 1 won 2 rounds
        $roundsQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $rounds = [
            new \Cake\ORM\Entity(['winner_id' => 10]), // Player 1 won round 1
            new \Cake\ORM\Entity(['winner_id' => 10]), // Player 1 won round 2
        ];

        $roundsQuery->expects($this->once())
            ->method('where')
            ->willReturnSelf();
        $roundsQuery->expects($this->once())
            ->method('toArray')
            ->willReturn($rounds);

        $matchesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($match);

        $roundsTable->expects($this->once())
            ->method('find')
            ->willReturn($roundsQuery);

        $matchesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedMatch) {
                return $savedMatch->player1_rounds_won === 2
                    && $savedMatch->winner_id === 10
                    && $savedMatch->status === 'completed';
            }))
            ->willReturn($match);

        $this->getTableLocator()->set('Matches', $matchesTable);
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $this->invokeRecalculateMatchWinner(1);

        // Assert - verified via callback
        $this->assertTrue(true);
    }

    public function testIncrementRoundVersionCreatesVersionRecord(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundVersionsTable&\PHPUnit\Framework\MockObject\MockObject $roundVersionsTable */
        $roundVersionsTable = $this->getMockForModel('RoundVersions', ['newEntity', 'save']);

        /** @var \App\Model\Table\RoundsTable&\PHPUnit\Framework\MockObject\MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get', 'save']);

        $round = new \Cake\ORM\Entity(['id' => 1, 'current_version' => 3]);
        $user = (object) ['id' => 5];

        $version = new \Cake\ORM\Entity([
            'round_id' => 1,
            'version' => 4,
            'updated_by' => 5,
            'change_type' => 'throw_corrected',
        ]);

        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($round);

        $roundsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedRound) {
                return $savedRound->current_version === 4;
            }))
            ->willReturn($round);

        $roundVersionsTable->expects($this->once())
            ->method('newEntity')
            ->with($this->callback(function ($data) {
                return $data['round_id'] === 1
                    && $data['version'] === 4
                    && $data['updated_by'] === 5
                    && $data['change_type'] === 'throw_corrected';
            }))
            ->willReturn($version);

        $roundVersionsTable->expects($this->once())
            ->method('save')
            ->with($version)
            ->willReturn($version);

        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('RoundVersions', $roundVersionsTable);

        // Act
        $this->invokeIncrementRoundVersion(1, 'throw_corrected', $user);

        // Assert - verified via callbacks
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
     * Helper method to invoke the protected recalculateRoundWinner method using reflection
     */
    private function invokeRecalculateRoundWinner(int $roundId): void
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('recalculateRoundWinner');
        $method->setAccessible(true);

        $method->invoke($this->service, $roundId);
    }

    /**
     * Helper method to invoke the protected recalculateMatchWinner method using reflection
     */
    private function invokeRecalculateMatchWinner(int $matchId): void
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('recalculateMatchWinner');
        $method->setAccessible(true);

        $method->invoke($this->service, $matchId);
    }

    /**
     * Helper method to invoke the protected incrementRoundVersion method using reflection
     */
    private function invokeIncrementRoundVersion(int $roundId, string $changeType, object $user): void
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('incrementRoundVersion');
        $method->setAccessible(true);

        $method->invoke($this->service, $roundId, $changeType, $user);
    }

    public function testCorrectThrowThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        /** @var \App\Model\Table\ThrowsTable&\PHPUnit\Framework\MockObject\MockObject $throwsTable */
        $throwsTable = $this->getMockForModel('Throws', ['get', 'save']);

        /** @var \App\Model\Table\LeaguesTable&\PHPUnit\Framework\MockObject\MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $ruleset = new \Cake\ORM\Entity([
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
        ]);

        $league = new \Cake\ORM\Entity(['id' => 1]);
        $league->ruleset = $ruleset;

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'league_id' => 1,
            'status' => 'in_progress',
        ]);

        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'is_complete' => false,
        ]);
        $round->match = $match;

        $throw = new \Cake\ORM\Entity([
            'id' => 1,
            'round_id' => 1,
            'target_zone' => 'outer',
            'points' => 2,
            'is_clutch_attempt' => false,
        ]);
        $throw->round = $round;

        $throwsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($throw);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($league);

        // Mock save to return false (failure)
        $throwsTable->expects($this->once())
            ->method('save')
            ->with($throw)
            ->willReturn(false);

        $this->getTableLocator()->set('Throws', $throwsTable);
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        $user = (object) ['id' => 1];

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to correct throw');

        // Act
        $this->service->correctThrow(1, 'bullseye', false, $user);
    }

    public function testAdminCorrectThrowThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        /** @var \App\Model\Table\ThrowsTable&\PHPUnit\Framework\MockObject\MockObject $throwsTable */
        $throwsTable = $this->getMockForModel('Throws', ['get', 'save']);

        $ruleset = new \Cake\ORM\Entity([
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
        ]);

        $league = new \Cake\ORM\Entity(['id' => 1]);
        $league->ruleset = $ruleset;

        $match = new \Cake\ORM\Entity([
            'id' => 1,
            'league_id' => 1,
        ]);
        $match->league = $league;

        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'is_complete' => true,
        ]);
        $round->match = $match;

        $throw = new \Cake\ORM\Entity([
            'id' => 1,
            'round_id' => 1,
            'target_zone' => 'outer',
            'points' => 2,
            'is_clutch_attempt' => false,
            'is_corrected' => false,
        ]);
        $throw->round = $round;

        $throwsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($throw);

        // Mock save to return false (failure)
        $throwsTable->expects($this->once())
            ->method('save')
            ->with($throw)
            ->willReturn(false);

        $this->getTableLocator()->set('Throws', $throwsTable);

        $user = (object) ['id' => 1];

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to correct throw');

        // Act
        $this->service->adminCorrectThrow(1, 'bullseye', false, $user);
    }

    public function testDeleteThrowThrowsExceptionWhenDeleteFails(): void
    {
        // Arrange
        /** @var \App\Model\Table\ThrowsTable&\PHPUnit\Framework\MockObject\MockObject $throwsTable */
        $throwsTable = $this->getMockForModel('Throws', ['get', 'delete']);

        $round = new \Cake\ORM\Entity([
            'id' => 1,
            'is_complete' => false,
        ]);

        $throw = new \Cake\ORM\Entity([
            'id' => 1,
            'round_id' => 1,
        ]);
        $throw->round = $round;

        $throwsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($throw);

        // Mock delete to return false (failure)
        $throwsTable->expects($this->once())
            ->method('delete')
            ->with($throw)
            ->willReturn(false);

        $this->getTableLocator()->set('Throws', $throwsTable);

        $user = (object) ['id' => 1];

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to delete throw');

        // Act
        $this->service->deleteThrow(1, $user);
    }
}
