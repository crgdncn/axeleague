<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\ScoringService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RoundsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\ThrowsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class ScoringServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        MatchesFixture::class,
        RoundsFixture::class,
        ThrowsFixture::class,
    ];

    protected ScoringService $service;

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

    public function testRecordThrowCreatesNewRoundIfNotExists(): void
    {
        // Arrange
        $match = $this->createMatch();
        $users = $this->getUsers(1);
        $roundNumber = 1;

        $roundsTable = $this->getTableLocator()->get('Rounds');
        $initialRoundCount = $roundsTable->find()->where(['match_id' => $match->id])->count();

        // Act
        $throw = $this->service->recordThrow($match->id, $users[0]->id, 'bullseye', false, $roundNumber);

        // Assert
        $this->assertNotNull($throw->id);
        $this->assertEquals($users[0]->id, $throw->player_id);
        $this->assertEquals('bullseye', $throw->target_zone);

        $finalRoundCount = $roundsTable->find()->where(['match_id' => $match->id])->count();
        $this->assertGreaterThan($initialRoundCount, $finalRoundCount);
    }

    public function testRecordThrowCalculatesCorrectPoints(): void
    {
        // Arrange
        $match = $this->createMatch();
        $users = $this->getUsers(1);

        // Act
        $throw = $this->service->recordThrow($match->id, $users[0]->id, 'bullseye', false, 1);

        // Assert
        $this->assertGreaterThan(0, $throw->points, 'Bullseye should have points');
    }

    public function testRecordThrowCalculatesClutchPoints(): void
    {
        // Arrange
        $match = $this->createMatch();
        $users = $this->getUsers(1);

        // Act
        $throw = $this->service->recordThrow($match->id, $users[0]->id, 'clutch_inner', true, 1);

        // Assert
        $this->assertTrue($throw->is_clutch_attempt);
        $this->assertGreaterThan(0, $throw->points, 'Clutch throw should have points');
    }

    public function testRecordThrowIncrementsThrowNumber(): void
    {
        // Arrange
        $match = $this->createMatch();
        $users = $this->getUsers(1);

        // Act - Record first throw
        $throw1 = $this->service->recordThrow($match->id, $users[0]->id, 'outer', false, 1);

        // Act - Record second throw
        $throw2 = $this->service->recordThrow($match->id, $users[0]->id, 'outer', false, 1);

        // Assert
        $this->assertEquals(1, $throw1->throw_number);
        $this->assertEquals(2, $throw2->throw_number);
    }

    public function testRecordThrowUpdatesRoundScores(): void
    {
        // Arrange
        $match = $this->createMatch();
        $roundNumber = 1;

        // Act - Record throws for both players
        $this->service->recordThrow($match->id, $match->player1_id, 'bullseye', false, $roundNumber);
        $this->service->recordThrow($match->id, $match->player2_id, 'outer', false, $roundNumber);

        // Assert
        $roundsTable = $this->getTableLocator()->get('Rounds');
        $round = $roundsTable->find()
            ->where(['match_id' => $match->id, 'round_number' => $roundNumber])
            ->first();

        $this->assertNotNull($round);
        $this->assertGreaterThan(0, $round->player1_score);
        $this->assertGreaterThan(0, $round->player2_score);
    }

    public function testRecordThrowThrowsExceptionOnInvalidMatch(): void
    {
        // Arrange
        $invalidMatchId = 99999;
        $users = $this->getUsers(1);

        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->recordThrow($invalidMatchId, $users[0]->id, 'bullseye', false, 1);
    }

    public function testRecordThrowReusesExistingRound(): void
    {
        // Arrange
        $match = $this->createMatch();
        $roundNumber = 1;

        $roundsTable = $this->getTableLocator()->get('Rounds');

        // Act - Record first throw (creates round)
        $this->service->recordThrow($match->id, $match->player1_id, 'bullseye', false, $roundNumber);
        $roundCountAfterFirst = $roundsTable->find()->where(['match_id' => $match->id])->count();

        // Act - Record second throw (should reuse round)
        $this->service->recordThrow($match->id, $match->player2_id, 'outer', false, $roundNumber);
        $roundCountAfterSecond = $roundsTable->find()->where(['match_id' => $match->id])->count();

        // Assert
        $this->assertEquals(1, $roundCountAfterFirst, 'First throw should create one round');
        $this->assertEquals(1, $roundCountAfterSecond, 'Second throw should reuse existing round, not create new one');
    }

    public function testCompleteRoundHandlesTiedScore(): void
    {
        // Arrange
        $match = $this->createMatch();
        $roundNumber = 1;

        // Record equal throws for both players (5 each, same target zones)
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'middle', false, $roundNumber);
            $this->service->recordThrow($match->id, $match->player2_id, 'middle', false, $roundNumber);
        }

        // Act - Manually complete the round
        $this->service->completeCurrentRound($match->id);

        // Assert
        $roundsTable = $this->getTableLocator()->get('Rounds');
        $round = $roundsTable->find()
            ->where(['match_id' => $match->id, 'round_number' => $roundNumber])
            ->first();

        $this->assertNotNull($round);
        $this->assertTrue($round->is_complete, 'Round should be completed');
        $this->assertEquals($round->player1_score, $round->player2_score, 'Scores should be equal');
        $this->assertNull($round->winner_id, 'Tied round should have no winner');
    }

    public function testCompleteRoundThrowsExceptionForTiedTournamentRound(): void
    {
        // Arrange - Create a tournament match
        $match = $this->createTournamentMatch();
        $roundNumber = 1;

        // Record equal throws for both players to create a tie
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'middle', false, $roundNumber);
            $this->service->recordThrow($match->id, $match->player2_id, 'middle', false, $roundNumber);
        }

        // Expect exception when completing the round with a tie
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Tournament rounds cannot tie. A tiebreak round must be played.');

        // Act - Manually complete the round (should throw exception for tied tournament)
        $this->service->completeCurrentRound($match->id);
    }

    public function testCompleteRoundMarksMatchCompletedWhenPlayer2WinsTwoRounds(): void
    {
        // Arrange
        $match = $this->createMatch();

        // Round 1: Player 2 wins
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'outer', false, 1);
            $this->service->recordThrow($match->id, $match->player2_id, 'bullseye', false, 1);
        }
        $this->service->completeCurrentRound($match->id);

        // Round 2: Player 2 wins
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'outer', false, 2);
            $this->service->recordThrow($match->id, $match->player2_id, 'bullseye', false, 2);
        }
        $this->service->completeCurrentRound($match->id);

        // Assert
        $matchesTable = $this->getTableLocator()->get('Matches');
        $updatedMatch = $matchesTable->get($match->id);

        $this->assertEquals(0, $updatedMatch->player1_rounds_won, 'Player 1 should have 0 rounds won');
        $this->assertEquals(2, $updatedMatch->player2_rounds_won, 'Player 2 should have 2 rounds won');
        $this->assertEquals($match->player2_id, $updatedMatch->winner_id, 'Player 2 should be match winner');
        $this->assertEquals('completed', $updatedMatch->status, 'Match should be completed');
    }

    public function testCompleteCurrentRoundThrowsExceptionWhenNoIncompleteRound(): void
    {
        // Arrange - Create a match and complete both rounds
        $match = $this->createMatch();

        // Complete Round 1
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'bullseye', false, 1);
            $this->service->recordThrow($match->id, $match->player2_id, 'outer', false, 1);
        }
        $this->service->completeCurrentRound($match->id);

        // Complete Round 2
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'bullseye', false, 2);
            $this->service->recordThrow($match->id, $match->player2_id, 'outer', false, 2);
        }
        $this->service->completeCurrentRound($match->id);

        // Assert - Trying to complete another round should throw exception
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No incomplete round found for this match');

        // Act - Try to complete when all rounds are already complete
        $this->service->completeCurrentRound($match->id);
    }

    public function testCompleteCurrentRoundThrowsExceptionWhenInsufficientThrows(): void
    {
        // Arrange - Create a match with incomplete throws
        $match = $this->createMatch();

        // Record only 3 throws for player 1 and 2 throws for player 2
        for ($i = 0; $i < 3; $i++) {
            $this->service->recordThrow($match->id, $match->player1_id, 'bullseye', false, 1);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->service->recordThrow($match->id, $match->player2_id, 'outer', false, 1);
        }

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot complete round: Player 1 has 3/5 throws, Player 2 has 2/5 throws');

        // Act - Try to complete when players haven't thrown 5 times each
        $this->service->completeCurrentRound($match->id);
    }

    private function createMatch(): object
    {
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);

        $matchesTable = $this->getTableLocator()->get('Matches');
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'scheduled',
        ]);

        $matchesTable->save($match);

        return $match;
    }

    private function createTournamentMatch(): object
    {
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);

        $matchesTable = $this->getTableLocator()->get('Matches');
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'scheduled',
            'is_tournament_match' => true,
        ]);

        $matchesTable->save($match);

        return $match;
    }

    private function createLeague(): object
    {
        $leaguesTable = $this->getTableLocator()->get('Leagues');
        $startDate = $this->faker->dateTimeBetween('+1 week', '+2 months');
        $duration = $this->faker->numberBetween(4, 8);

        $league = $leaguesTable->newEntity([
            'name' => ucfirst($this->faker->words(2, true)) . ' League',
            'ruleset_id' => 1,
            'day_of_week' => $this->faker->dayOfWeek(),
            'time' => $this->faker->time('H:i:s'),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => (clone $startDate)->modify("+{$duration} weeks")->format('Y-m-d'),
            'duration' => $duration,
            'is_marathon' => true,
            'cost' => $this->faker->randomFloat(2, 30, 100),
            'max_players' => $this->faker->randomElement([12, 16, 20, 24, 28]),
        ]);

        $leaguesTable->save($league);

        return $league;
    }

    private function createWeek(int $leagueId): object
    {
        $weeksTable = $this->getTableLocator()->get('Weeks');

        $week = $weeksTable->newEntity([
            'league_id' => $leagueId,
            'week_number' => 1,
            'scheduled_date' => $this->faker->dateTimeBetween('+1 week', '+2 months')->format('Y-m-d'),
        ]);

        $weeksTable->save($week);

        return $week;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
