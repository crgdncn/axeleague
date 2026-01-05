<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration;

use App\Service\Entity\BracketService;
use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\StandingsService;
use App\Service\Entity\TournamentService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\PlayerStatisticsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\TournamentBracketsFixture;
use App\Test\Fixture\TournamentParticipantsFixture;
use App\Test\Fixture\TournamentsFixture;
use App\Test\Fixture\UsersFixture;

/**
 * Integration tests for complete tournament workflow
 *
 * Tests the end-to-end tournament creation, bracket generation,
 * and absence management
 */
class TournamentWorkflowTest extends IntegrationTestCase
{
    protected array $fixtures = [
        UsersFixture::class,
        RulesetsFixture::class,
        LeaguesFixture::class,
        PlayerStatisticsFixture::class,
        TournamentsFixture::class,
        TournamentParticipantsFixture::class,
        TournamentBracketsFixture::class,
    ];

    private TournamentService $tournamentService;
    private StandingsService $standingsService;
    private BracketService $bracketService;
    private PlayerAxeNameService $playerAxeNameService;

    public function setUp(): void
    {
        parent::setUp();

        $this->standingsService = new StandingsService();
        $this->bracketService = new BracketService();
        $this->playerAxeNameService = new PlayerAxeNameService();
        $this->tournamentService = new TournamentService(
            $this->standingsService,
            $this->bracketService,
            $this->playerAxeNameService,
        );
    }

    public function testCreateTournamentWithEightParticipants(): void
    {
        // Arrange - Create a league with 8 players with statistics
        $league = $this->createLeagueWithPlayers(8);

        // Act - Create tournament
        $tournament = $this->tournamentService->createTournament($league->id, 8);

        // Assert
        $this->assertEquals($league->id, $tournament->league_id);
        $this->assertEquals(8, $tournament->max_participants);
        $this->assertEquals(8, $tournament->actual_participants);
        $this->assertEquals('pending', $tournament->status);

        // Verify participants were created with correct seeding
        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participants = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->orderBy(['seed_position' => 'ASC'])
            ->toArray();

        $this->assertCount(8, $participants);

        // Verify seeding matches standings (player with most wins gets seed 1)
        $this->assertEquals(1, $participants[0]->seed_position);
        $this->assertEquals(8, $participants[7]->seed_position);
    }

    public function testCreateTournamentWithTwelveParticipants(): void
    {
        // Arrange - Create league with 12 players
        $league = $this->createLeagueWithPlayers(12);

        // Act
        $tournament = $this->tournamentService->createTournament($league->id, 12);

        // Assert
        $this->assertEquals(12, $tournament->actual_participants);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participantCount = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->count();

        $this->assertEquals(12, $participantCount);
    }

    public function testGenerateBracketForEightParticipants(): void
    {
        // Arrange - Create tournament with 8 participants
        $league = $this->createLeagueWithPlayers(8);
        $tournament = $this->tournamentService->createTournament($league->id, 8);

        // Act - Generate bracket
        $bracket = $this->tournamentService->generateBracket($tournament->id);

        // Assert bracket structure
        $this->assertArrayHasKey('winners', $bracket);
        $this->assertArrayHasKey('losers', $bracket);
        $this->assertArrayHasKey('structure', $bracket);

        // Verify structure for 8 participants
        $this->assertEquals(8, $bracket['structure']['bracket_size']);
        $this->assertEquals(0, $bracket['structure']['bye_count']);
        $this->assertEquals(3, $bracket['structure']['winners_rounds']); // 8 -> 4 -> 2 -> 1

        // Verify winners bracket brackets were created
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $winnersBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
            ])
            ->toArray();

        // Winners bracket: Round 1 = 4 matches, Round 2 = 2 matches, Round 3 = 1 match = 7 total
        $this->assertCount(7, $winnersBrackets);

        // Verify first round has participants assigned
        $round1Brackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
            ])
            ->toArray();

        $this->assertCount(4, $round1Brackets);

        foreach ($round1Brackets as $bracket) {
            $this->assertNotNull($bracket->participant1_id, 'Round 1 should have participant1');
            $this->assertNotNull($bracket->participant2_id, 'Round 1 should have participant2');
        }

        // Verify tournament status updated
        $tournamentsTable = $this->fetchTable('Tournaments');
        $updatedTournament = $tournamentsTable->get($tournament->id);
        $this->assertEquals('in_progress', $updatedTournament->status);
    }

    public function testGenerateBracketWithByes(): void
    {
        // Arrange - Create tournament with 5 participants (bracket size 8, so 3 byes)
        $league = $this->createLeagueWithPlayers(5);
        $tournament = $this->tournamentService->createTournament($league->id, 5);

        // Act
        $bracket = $this->tournamentService->generateBracket($tournament->id);

        // Assert
        $this->assertEquals(8, $bracket['structure']['bracket_size']);
        $this->assertEquals(3, $bracket['structure']['bye_count']);

        // Check for bye matches in round 1
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $byeBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
                'is_bye' => true,
            ])
            ->toArray();

        $this->assertCount(3, $byeBrackets, 'Should have 3 byes for 5 participants');

        // Verify bye brackets are marked complete with winner assigned
        foreach ($byeBrackets as $byeBracket) {
            $this->assertTrue($byeBracket->is_complete);
            $this->assertNotNull($byeBracket->winner_id);
            $this->assertNull($byeBracket->participant2_id);
        }
    }

    public function testMarkParticipantAbsent(): void
    {
        // Arrange
        $league = $this->createLeagueWithPlayers(8);
        $tournament = $this->tournamentService->createTournament($league->id, 8);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        // Get an admin user for marking absent
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Act - Mark as absent
        $updatedParticipant = $this->tournamentService->markParticipantAbsent(
            $tournament->id,
            $participant->user_id,
            $admin->id,
        );

        // Assert
        $this->assertTrue($updatedParticipant->is_absent);
        $this->assertEquals($admin->id, $updatedParticipant->marked_absent_by);
        $this->assertNotNull($updatedParticipant->marked_absent_at);
    }

    public function testUnmarkParticipantAbsent(): void
    {
        // Arrange
        $league = $this->createLeagueWithPlayers(8);
        $tournament = $this->tournamentService->createTournament($league->id, 8);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        // Get an admin user
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Mark as absent first
        $this->tournamentService->markParticipantAbsent(
            $tournament->id,
            $participant->user_id,
            $admin->id,
        );

        // Act - Unmark
        $updatedParticipant = $this->tournamentService->unmarkParticipantAbsent(
            $tournament->id,
            $participant->user_id,
        );

        // Assert
        $this->assertFalse($updatedParticipant->is_absent);
        $this->assertNull($updatedParticipant->marked_absent_by);
        $this->assertNull($updatedParticipant->marked_absent_at);
    }

    public function testCannotGenerateBracketForPendingTournamentAfterStarted(): void
    {
        // Arrange
        $league = $this->createLeagueWithPlayers(8);
        $tournament = $this->tournamentService->createTournament($league->id, 8);

        // Generate bracket once
        $this->tournamentService->generateBracket($tournament->id);

        // Expect exception when trying to generate again
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Bracket can only be generated for pending tournaments');

        // Act
        $this->tournamentService->generateBracket($tournament->id);
    }

    public function testCannotMarkAbsentAfterBracketGeneration(): void
    {
        // Arrange
        $league = $this->createLeagueWithPlayers(8);
        $tournament = $this->tournamentService->createTournament($league->id, 8);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        // Generate bracket
        $this->tournamentService->generateBracket($tournament->id);

        // Expect exception
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Participants can only be marked absent before bracket generation');

        // Act
        $this->tournamentService->markParticipantAbsent(
            $tournament->id,
            $participant->user_id,
            999,
        );
    }

    /**
     * Helper to create a league with players and statistics
     */
    private function createLeagueWithPlayers(int $playerCount): object
    {
        $leaguesTable = $this->fetchTable('Leagues');
        $usersTable = $this->fetchTable('Users');
        $statsTable = $this->fetchTable('PlayerStatistics');

        // Create league
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Tournament',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 100.00,
            'max_players' => $playerCount,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($league);

        // Create players with decreasing win records
        for ($i = 1; $i <= $playerCount; $i++) {
            $user = $usersTable->newEntity([
                'email' => "player{$i}@test.com",
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => "Player {$i}",
                'role' => 'player',
                'is_active' => true,
            ]);
            $usersTable->save($user);

            // Create statistics (player 1 has most wins, decreasing)
            $stats = $statsTable->newEntity([
                'user_id' => $user->id,
                'league_id' => $league->id,
                'total_matches' => 10,
                'matches_won' => $playerCount - $i + 1, // 8, 7, 6, 5, 4, 3, 2, 1
                'total_rounds' => 30,
                'rounds_won' => ($playerCount - $i + 1) * 2,
                'total_throws' => 150,
                'total_points' => ($playerCount - $i + 1) * 100,
            ]);
            $statsTable->save($stats);
        }

        return $league;
    }
}
