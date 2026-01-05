<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\BracketService;
use App\Service\Entity\MatchService;
use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\LanesFixture;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\TournamentBracketsFixture;
use App\Test\Fixture\TournamentParticipantsFixture;
use App\Test\Fixture\TournamentsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class MatchServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        MatchesFixture::class,
        ArenasFixture::class,
        LanesFixture::class,
        TournamentsFixture::class,
        TournamentParticipantsFixture::class,
        TournamentBracketsFixture::class,
    ];

    protected MatchService $service;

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

    public function testGetMatchesReturnsAllMatches(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);
        $this->createMatch($league->id, $week->id, $users[1]->id, $users[0]->id);

        // Act
        $matches = $this->service->getMatches();

        // Assert
        $this->assertIsArray($matches);
        $this->assertCount(2, $matches);
    }

    public function testGetMatchesFiltersByLeagueId(): void
    {
        // Arrange
        $league1 = $this->createLeague();
        $league2 = $this->createLeague();
        $week1 = $this->createWeek($league1->id);
        $week2 = $this->createWeek($league2->id);
        $users = $this->getUsers(2);

        $this->createMatch($league1->id, $week1->id, $users[0]->id, $users[1]->id);
        $this->createMatch($league2->id, $week2->id, $users[0]->id, $users[1]->id);

        // Act
        $matches = $this->service->getMatches($league1->id);

        // Assert
        $this->assertCount(1, $matches);
        foreach ($matches as $match) {
            $this->assertEquals($league1->id, $match->league_id);
        }
    }

    public function testMoveMatchSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week1 = $this->createWeek($league->id, 1);
        $week2 = $this->createWeek($league->id, 2);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week1->id, $users[0]->id, $users[1]->id);

        // Act
        $updatedMatch = $this->service->moveMatch($match->id, $week2->id);

        // Assert
        $this->assertEquals($week2->id, $updatedMatch->week_id);
    }

    public function testMoveMatchThrowsExceptionOnInvalidMatch(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $invalidMatchId = 99999;

        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->moveMatch($invalidMatchId, $week->id);
    }

    public function testForfeitMatchSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        // Act
        $forfeitedMatch = $this->service->forfeitMatch($match->id, $users[1]->id);

        // Assert
        $this->assertEquals('forfeited', $forfeitedMatch->status);
        $this->assertEquals($users[1]->id, $forfeitedMatch->forfeit_player_id);
        $this->assertNotNull($forfeitedMatch->winner_id);
        $this->assertNotEquals($users[1]->id, $forfeitedMatch->winner_id);
    }

    public function testLockMatchSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);
        $lane = $this->getLane();

        // Act
        $lockedMatch = $this->service->lockMatch($match->id, $lane->id);

        // Assert
        $this->assertEquals('in_progress', $lockedMatch->status);
        $this->assertEquals($lane->id, $lockedMatch->locked_by_lane_id);
        $this->assertNotNull($lockedMatch->locked_at);
    }

    public function testLockMatchThrowsExceptionWhenAlreadyLockedByDifferentLane(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        $lanesTable = $this->getTableLocator()->get('Lanes');
        $lanes = $lanesTable->find()->limit(2)->toArray();
        $lane1 = $lanes[0];
        $lane2 = $lanes[1];

        // Lock the match with lane1
        $this->service->lockMatch($match->id, $lane1->id);

        // Expect exception when trying to lock with lane2
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Match is already locked by lane {$lane1->id}. Cannot lock from lane {$lane2->id}.");

        // Act - Try to lock from different lane
        $this->service->lockMatch($match->id, $lane2->id);
    }

    public function testLockMatchSucceedsWhenRelockingFromSameLane(): void
    {
        // Arrange - Simulates page refresh/reconnection scenario
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);
        $lane = $this->getLane();

        // Lock the match initially
        $lockedMatch1 = $this->service->lockMatch($match->id, $lane->id);
        $firstLockTime = $lockedMatch1->locked_at;

        // Act - Re-lock from the same lane (simulates reconnection)
        sleep(1); // Ensure timestamp would differ if updated
        $lockedMatch2 = $this->service->lockMatch($match->id, $lane->id);

        // Assert - Should succeed without error
        $this->assertEquals('in_progress', $lockedMatch2->status);
        $this->assertEquals($lane->id, $lockedMatch2->locked_by_lane_id);
        $this->assertNotNull($lockedMatch2->locked_at);

        // Verify the match is still locked by the same lane
        $matchesTable = $this->getTableLocator()->get('Matches');
        $reloadedMatch = $matchesTable->get($match->id);
        $this->assertEquals($lane->id, $reloadedMatch->locked_by_lane_id);
    }

    public function testUnlockMatchSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);
        $lane = $this->getLane();

        // Lock the match first
        $this->service->lockMatch($match->id, $lane->id);

        // Act
        $unlockedMatch = $this->service->unlockMatch($match->id);

        // Assert
        $this->assertNull($unlockedMatch->locked_by_lane_id);
        $this->assertNull($unlockedMatch->locked_at);
        $this->assertEquals('in_progress', $unlockedMatch->status); // Status stays in_progress
    }

    public function testUnlockMatchThrowsExceptionWhenMatchIsCompleted(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        // Set match to completed
        $matchesTable = $this->getTableLocator()->get('Matches');
        $match->status = 'completed';
        $match->winner_id = $users[0]->id;
        $matchesTable->save($match);

        // Expect exception
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot unlock a completed match');

        // Act
        $this->service->unlockMatch($match->id);
    }

    public function testResetMatchSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);
        $lane = $this->getLane();

        // Lock and update match scores
        $this->service->lockMatch($match->id, $lane->id);
        $matchesTable = $this->getTableLocator()->get('Matches');
        $match = $matchesTable->get($match->id);
        $match->player1_rounds_won = 2;
        $match->player2_rounds_won = 1;
        $match->winner_id = $users[0]->id;
        $matchesTable->save($match);

        // Act
        $resetMatch = $this->service->resetMatch($match->id, false);

        // Assert
        $this->assertEquals('scheduled', $resetMatch->status);
        $this->assertNull($resetMatch->locked_by_lane_id);
        $this->assertNull($resetMatch->locked_at);
        $this->assertEquals(0, $resetMatch->player1_rounds_won);
        $this->assertEquals(0, $resetMatch->player2_rounds_won);
        $this->assertNull($resetMatch->winner_id);
    }

    public function testResetMatchWithClearRounds(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);
        $lane = $this->getLane();

        // Lock match and create rounds
        $this->service->lockMatch($match->id, $lane->id);

        $roundsTable = $this->getTableLocator()->get('Rounds');
        $round2 = $roundsTable->newEntity([
            'match_id' => $match->id,
            'round_number' => 2,
            'player1_score' => 10,
            'player2_score' => 8,
            'is_complete' => false,
        ]);
        $roundsTable->save($round2);

        // Act
        $resetMatch = $this->service->resetMatch($match->id, true);

        // Assert - Match is reset
        $this->assertEquals('scheduled', $resetMatch->status);

        // Assert - All rounds are deleted
        $remainingRounds = $roundsTable->find()
            ->where(['match_id' => $match->id])
            ->count();
        $this->assertEquals(0, $remainingRounds);
    }

    public function testResetMatchThrowsExceptionWhenAlreadyScheduled(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        // Expect exception - match is already scheduled
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Match is already in scheduled status');

        // Act
        $this->service->resetMatch($match->id);
    }

    public function testCompleteTournamentMatchSuccessfully(): void
    {
        // Arrange
        $users = $this->getUsers(2);
        $tournament = $this->createTournament();
        $participants = $this->createTournamentParticipants($tournament->id, $users);
        $bracket = $this->createTournamentBracket(
            $tournament->id,
            $participants[0]->id,
            $participants[1]->id,
        );

        $match = $this->createTournamentMatch(
            $tournament->id,
            $bracket->id,
            $users[0]->id,
            $users[1]->id,
            $users[0]->id, // player1 wins
        );

        $bracketService = new BracketService();

        // Act
        $completedMatch = $this->service->completeTournamentMatch($match->id, $bracketService);

        // Assert
        $this->assertEquals($users[0]->id, $completedMatch->winner_id);

        // Verify bracket was updated
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $updatedBracket = $bracketsTable->get($bracket->id);
        $this->assertEquals($participants[0]->id, $updatedBracket->winner_id);
        $this->assertEquals($participants[1]->id, $updatedBracket->loser_id);
        $this->assertTrue($updatedBracket->is_complete);
    }

    public function testCompleteTournamentMatchThrowsExceptionForNonTournamentMatch(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        $bracketService = new BracketService();

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Not a tournament match');

        // Act
        $this->service->completeTournamentMatch($match->id, $bracketService);
    }

    public function testCompleteTournamentMatchThrowsExceptionWhenNoWinner(): void
    {
        // Arrange
        $users = $this->getUsers(2);
        $tournament = $this->createTournament();
        $participants = $this->createTournamentParticipants($tournament->id, $users);
        $bracket = $this->createTournamentBracket(
            $tournament->id,
            $participants[0]->id,
            $participants[1]->id,
        );

        $match = $this->createTournamentMatch(
            $tournament->id,
            $bracket->id,
            $users[0]->id,
            $users[1]->id,
            null, // No winner
        );

        $bracketService = new BracketService();

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Match has no winner');

        // Act
        $this->service->completeTournamentMatch($match->id, $bracketService);
    }

    public function testCompleteTournamentMatchThrowsExceptionWhenNoBracket(): void
    {
        // Arrange
        $users = $this->getUsers(2);
        $tournament = $this->createTournament();

        // Create a week for the match
        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $tournament->league_id,
            'week_number' => 1,
            'scheduled_date' => date('Y-m-d'),
        ]);
        $weeksTable->save($week);

        $matchesTable = $this->fetchTable('Matches');
        $match = $matchesTable->newEntity([
            'league_id' => $tournament->league_id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'is_tournament_match' => true,
            'winner_id' => $users[0]->id,
            'status' => 'completed',
            // tournament_bracket_id is null
        ]);
        $matchesTable->save($match);

        $bracketService = new BracketService();

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Match has no associated bracket');

        // Act
        $this->service->completeTournamentMatch($match->id, $bracketService);
    }

    public function testCompleteTournamentMatchAdvancesWinnerAndLoser(): void
    {
        // Arrange
        $existingUsers = $this->getUsers(4);

        // If we don't have enough users, create them
        $usersTable = $this->fetchTable('Users');
        while (count($existingUsers) < 4) {
            $user = $usersTable->newEntity([
                'email' => 'testuser' . uniqid() . '@test.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test User ' . uniqid(),
                'role' => 'player',
                'is_active' => true,
            ]);
            $usersTable->save($user);
            $existingUsers[] = $user;
        }

        $users = $existingUsers;
        $tournament = $this->createTournament();
        $participants = $this->createTournamentParticipants($tournament->id, $users);

        // Create two first-round brackets
        $bracket1 = $this->createTournamentBracket(
            $tournament->id,
            $participants[0]->id,
            $participants[1]->id,
            'winners',
            1,
            1,
        );

        $bracket2 = $this->createTournamentBracket(
            $tournament->id,
            $participants[2]->id,
            $participants[3]->id,
            'winners',
            1,
            2,
        );

        // Create second-round bracket that bracket1 feeds into
        $bracket3 = $this->createTournamentBracket(
            $tournament->id,
            null,
            null,
            'winners',
            2,
            1,
        );

        // Create losers bracket that receives losers from bracket1
        $losersBracket = $this->createTournamentBracket(
            $tournament->id,
            null,
            null,
            'losers',
            1,
            1,
        );

        // Link brackets
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $bracket1->feeds_to_bracket_id = $bracket3->id;
        $bracket1->loser_feeds_to_bracket_id = $losersBracket->id;
        $bracketsTable->save($bracket1);

        // Create match for bracket1
        $match = $this->createTournamentMatch(
            $tournament->id,
            $bracket1->id,
            $users[0]->id,
            $users[1]->id,
            $users[0]->id, // player1 wins
        );

        $bracketService = new BracketService();

        // Act
        $this->service->completeTournamentMatch($match->id, $bracketService);

        // Assert - Winner advanced to next winners bracket
        $updatedBracket3 = $bracketsTable->get($bracket3->id);
        $this->assertTrue(
            $updatedBracket3->participant1_id === $participants[0]->id
            || $updatedBracket3->participant2_id === $participants[0]->id,
            'Winner should advance to next winners bracket',
        );

        // Assert - Loser advanced to losers bracket
        $updatedLosersBracket = $bracketsTable->get($losersBracket->id);
        $this->assertTrue(
            $updatedLosersBracket->participant1_id === $participants[1]->id
            || $updatedLosersBracket->participant2_id === $participants[1]->id,
            'Loser should advance to losers bracket',
        );
    }

    public function testCompleteTournamentMatchWhenPlayer2Wins(): void
    {
        // Arrange
        $users = $this->getUsers(2);
        $tournament = $this->createTournament();
        $participants = $this->createTournamentParticipants($tournament->id, $users);
        $bracket = $this->createTournamentBracket(
            $tournament->id,
            $participants[0]->id,
            $participants[1]->id,
        );

        $match = $this->createTournamentMatch(
            $tournament->id,
            $bracket->id,
            $users[0]->id,
            $users[1]->id,
            $users[1]->id, // player2 wins
        );

        $bracketService = new BracketService();

        // Act
        $completedMatch = $this->service->completeTournamentMatch($match->id, $bracketService);

        // Assert
        $this->assertEquals($users[1]->id, $completedMatch->winner_id);

        // Verify bracket was updated with correct winner/loser
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $updatedBracket = $bracketsTable->get($bracket->id);
        $this->assertEquals($participants[1]->id, $updatedBracket->winner_id);
        $this->assertEquals($participants[0]->id, $updatedBracket->loser_id);
        $this->assertTrue($updatedBracket->is_complete);
    }

    public function testCompleteTournamentMatchThrowsExceptionWhenParticipantIdsMismatch(): void
    {
        // Arrange
        $users = $this->getUsers(3); // Need 3 users
        $tournament = $this->createTournament();
        $participants = $this->createTournamentParticipants($tournament->id, [$users[0], $users[1]]);
        $bracket = $this->createTournamentBracket(
            $tournament->id,
            $participants[0]->id,
            $participants[1]->id,
        );

        // Create match where winner is a different user (not in the bracket participants)
        $match = $this->createTournamentMatch(
            $tournament->id,
            $bracket->id,
            $users[0]->id,
            $users[1]->id,
            $users[2]->id, // Different user as winner - doesn't match any participant
        );

        $bracketService = new BracketService();

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Could not determine participant IDs');

        // Act
        $this->service->completeTournamentMatch($match->id, $bracketService);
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

    private function createWeek(int $leagueId, int $weekNumber = 1): object
    {
        $weeksTable = $this->getTableLocator()->get('Weeks');

        $week = $weeksTable->newEntity([
            'league_id' => $leagueId,
            'week_number' => $weekNumber,
            'scheduled_date' => $this->faker->dateTimeBetween('+1 week', '+2 months')->format('Y-m-d'),
        ]);

        $weeksTable->save($week);

        return $week;
    }

    private function createMatch(int $leagueId, int $weekId, int $player1Id, int $player2Id): object
    {
        $matchesTable = $this->getTableLocator()->get('Matches');

        $match = $matchesTable->newEntity([
            'league_id' => $leagueId,
            'week_id' => $weekId,
            'player1_id' => $player1Id,
            'player2_id' => $player2Id,
            'match_order' => $this->faker->numberBetween(1, 10),
            'status' => 'scheduled',
        ]);

        $matchesTable->save($match);

        return $match;
    }

    private function getLane(): object
    {
        $lanesTable = $this->getTableLocator()->get('Lanes');

        return $lanesTable->find()->first();
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }

    private function createTournament(): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');
        $league = $this->createLeague();

        $tournament = $tournamentsTable->newEntity([
            'league_id' => $league->id,
            'max_participants' => 16,
            'actual_participants' => 8,
            'status' => 'in_progress',
        ]);

        $tournamentsTable->save($tournament);

        return $tournament;
    }

    private function createTournamentParticipants(int $tournamentId, array $users): array
    {
        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participants = [];

        foreach ($users as $index => $user) {
            $participant = $participantsTable->newEntity([
                'tournament_id' => $tournamentId,
                'user_id' => $user->id,
                'seed_position' => $index + 1,
                'is_absent' => false,
            ]);

            $participantsTable->save($participant);
            $participants[] = $participant;
        }

        return $participants;
    }

    private function createTournamentBracket(
        int $tournamentId,
        ?int $participant1Id,
        ?int $participant2Id,
        string $bracketType = 'winners',
        int $roundNumber = 1,
        int $matchNumber = 1,
    ): object {
        $bracketsTable = $this->fetchTable('TournamentBrackets');

        $bracket = $bracketsTable->newEntity([
            'tournament_id' => $tournamentId,
            'bracket_type' => $bracketType,
            'round_number' => $roundNumber,
            'match_number' => $matchNumber,
            'participant1_id' => $participant1Id,
            'participant2_id' => $participant2Id,
            'is_bye' => false,
            'is_complete' => false,
        ]);

        $bracketsTable->save($bracket);

        return $bracket;
    }

    private function createTournamentMatch(
        int $tournamentId,
        int $bracketId,
        int $player1Id,
        int $player2Id,
        ?int $winnerId,
    ): object {
        $matchesTable = $this->fetchTable('Matches');
        $tournamentsTable = $this->fetchTable('Tournaments');
        $tournament = $tournamentsTable->get($tournamentId);

        // Create a week for the tournament match
        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $tournament->league_id,
            'week_number' => 1,
            'scheduled_date' => date('Y-m-d'),
        ]);
        $weeksTable->save($week);

        $match = $matchesTable->newEntity([
            'league_id' => $tournament->league_id,
            'week_id' => $week->id,
            'player1_id' => $player1Id,
            'player2_id' => $player2Id,
            'match_order' => 1,
            'is_tournament_match' => true,
            'tournament_bracket_id' => $bracketId,
            'winner_id' => $winnerId,
            'status' => $winnerId ? 'completed' : 'in_progress',
        ]);

        $matchesTable->save($match);

        return $match;
    }
}
