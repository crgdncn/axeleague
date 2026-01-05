<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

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
use App\Test\TestCase\Integration\IntegrationTestCase;
use Cake\I18n\DateTime;

/**
 * Integration tests for TournamentService
 *
 * Tests tournament management with real database operations
 */
class TournamentServiceTest extends IntegrationTestCase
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

    private TournamentService $service;

    public function setUp(): void
    {
        parent::setUp();

        $standingsService = new StandingsService();
        $bracketService = new BracketService();
        $playerAxenameService = new PlayerAxenameService();

        $this->service = new TournamentService(
            $standingsService,
            $bracketService,
            $playerAxenameService,
        );
    }

    public function testCreateTournamentSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(8);

        // Act
        $tournament = $this->service->createTournament($league->id, 8);

        // Assert
        $this->assertNotNull($tournament->id);
        $this->assertEquals($league->id, $tournament->league_id);
        $this->assertEquals(8, $tournament->max_participants);
        $this->assertEquals(8, $tournament->actual_participants);
        $this->assertEquals('pending', $tournament->status);
    }

    public function testCreateTournamentCreatesParticipantsWithCorrectSeeding(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(5);

        // Act
        $tournament = $this->service->createTournament($league->id, 5);

        // Assert - Verify participants created
        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participants = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->orderBy(['seed_position' => 'ASC'])
            ->toArray();

        $this->assertCount(5, $participants);

        // Verify seeding is based on standings (highest wins gets seed 1)
        for ($i = 0; $i < 5; $i++) {
            $this->assertEquals($i + 1, $participants[$i]->seed_position);
        }
    }

    public function testCreateTournamentThrowsExceptionForNonExistentLeague(): void
    {
        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('League not found');

        // Act
        $this->service->createTournament(99999, 8);
    }

    public function testCreateTournamentThrowsExceptionIfTournamentAlreadyExists(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(8);
        $this->service->createTournament($league->id, 8);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Tournament already exists for this league');

        // Act
        $this->service->createTournament($league->id, 8);
    }

    public function testCreateTournamentThrowsExceptionForInsufficientParticipants(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(1);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('League does not have enough participants');

        // Act
        $this->service->createTournament($league->id, 8);
    }


    public function testGenerateBracketCreatesCorrectStructure(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(8);
        $tournament = $this->service->createTournament($league->id, 8);

        // Act
        $bracket = $this->service->generateBracket($tournament->id);

        // Assert
        $this->assertArrayHasKey('winners', $bracket);
        $this->assertArrayHasKey('losers', $bracket);
        $this->assertArrayHasKey('structure', $bracket);

        $this->assertEquals(8, $bracket['structure']['bracket_size']);
        $this->assertEquals(0, $bracket['structure']['bye_count']);
    }

    public function testGenerateBracketUpdatesTournamentStatus(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        // Act
        $this->service->generateBracket($tournament->id);

        // Assert
        $tournamentsTable = $this->fetchTable('Tournaments');
        $updatedTournament = $tournamentsTable->get($tournament->id);

        $this->assertEquals('in_progress', $updatedTournament->status);
        $this->assertNotNull($updatedTournament->starts_at);
    }

    public function testGenerateBracketThrowsExceptionIfNotPending(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);
        $this->service->generateBracket($tournament->id);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Bracket can only be generated for pending tournaments');

        // Act
        $this->service->generateBracket($tournament->id);
    }

    public function testMarkParticipantAbsentSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Act
        $updatedParticipant = $this->service->markParticipantAbsent(
            $tournament->id,
            $participant->user_id,
            $admin->id,
        );

        // Assert
        $this->assertTrue($updatedParticipant->is_absent);
        $this->assertEquals($admin->id, $updatedParticipant->marked_absent_by);
        $this->assertInstanceOf(DateTime::class, $updatedParticipant->marked_absent_at);
    }

    public function testMarkParticipantAbsentThrowsExceptionAfterBracketGeneration(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);
        $this->service->generateBracket($tournament->id);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Participants can only be marked absent before bracket generation');

        // Act
        $this->service->markParticipantAbsent($tournament->id, $participant->user_id, $admin->id);
    }

    public function testUnmarkParticipantAbsentSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Mark absent first
        $this->service->markParticipantAbsent($tournament->id, $participant->user_id, $admin->id);

        // Act
        $updatedParticipant = $this->service->unmarkParticipantAbsent(
            $tournament->id,
            $participant->user_id,
        );

        // Assert
        $this->assertFalse($updatedParticipant->is_absent);
        $this->assertNull($updatedParticipant->marked_absent_by);
        $this->assertNull($updatedParticipant->marked_absent_at);
    }

    public function testStartTournamentSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        // Act
        $startedTournament = $this->service->startTournament($tournament->id);

        // Assert
        $this->assertEquals('in_progress', $startedTournament->status);
        $this->assertInstanceOf(DateTime::class, $startedTournament->starts_at);
    }

    public function testCompleteTournamentSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);
        $this->service->startTournament($tournament->id);

        // Act
        $completedTournament = $this->service->completeTournament($tournament->id);

        // Assert
        $this->assertEquals('completed', $completedTournament->status);
        $this->assertInstanceOf(DateTime::class, $completedTournament->completed_at);
    }

    public function testCompleteTournamentThrowsExceptionIfNotInProgress(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Only in-progress tournaments can be completed');

        // Act
        $this->service->completeTournament($tournament->id);
    }

    public function testCreateTournamentThrowsExceptionForInvalidMaxParticipants(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Tournament requires at least 2 participants');

        // Act
        $this->service->createTournament($league->id, 1);
    }

    public function testGenerateBracketThrowsExceptionWhenNotEnoughParticipantsAfterAbsences(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(2);
        $tournament = $this->service->createTournament($league->id, 2);

        // Mark both participants as absent
        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participants = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->toArray();

        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        foreach ($participants as $participant) {
            $this->service->markParticipantAbsent($tournament->id, $participant->user_id, $admin->id);
        }

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Not enough participants to generate bracket');

        // Act
        $this->service->generateBracket($tournament->id);
    }

    public function testMarkParticipantAbsentThrowsExceptionForNonExistentParticipant(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Participant not found');

        // Act
        $this->service->markParticipantAbsent($tournament->id, 99999, $admin->id);
    }

    public function testUnmarkParticipantAbsentThrowsExceptionAfterBracketGeneration(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        $participantsTable = $this->fetchTable('TournamentParticipants');
        $participant = $participantsTable->find()
            ->where(['tournament_id' => $tournament->id])
            ->first();

        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->first();

        // Mark participant absent
        $this->service->markParticipantAbsent($tournament->id, $participant->user_id, $admin->id);

        // Generate bracket (changes status to in_progress)
        $this->service->generateBracket($tournament->id);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Participants can only be unmarked absent before bracket generation');

        // Act
        $this->service->unmarkParticipantAbsent($tournament->id, $participant->user_id);
    }

    public function testUnmarkParticipantAbsentThrowsExceptionForNonExistentParticipant(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Participant not found');

        // Act
        $this->service->unmarkParticipantAbsent($tournament->id, 99999);
    }

    public function testStartTournamentThrowsExceptionIfNotPending(): void
    {
        // Arrange
        $league = $this->createLeagueWithStats(4);
        $tournament = $this->service->createTournament($league->id, 4);

        // Start it once
        $this->service->startTournament($tournament->id);

        // Expect
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Only pending tournaments can be started');

        // Act - Try to start again
        $this->service->startTournament($tournament->id);
    }

    public function testGenerateBracketForInvalidTournamentId(): void
    {
        // Expect
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->generateBracket(99999);
    }

    public function testMarkParticipantAbsentForInvalidTournamentId(): void
    {
        // Expect
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->markParticipantAbsent(99999, 1, 1);
    }

    public function testUnmarkParticipantAbsentForInvalidTournamentId(): void
    {
        // Expect
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->unmarkParticipantAbsent(99999, 1);
    }

    public function testStartTournamentForInvalidTournamentId(): void
    {
        // Expect
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->startTournament(99999);
    }

    public function testCompleteTournamentForInvalidTournamentId(): void
    {
        // Expect
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->completeTournament(99999);
    }

    // Helper methods

    private function createLeagueWithStats(int $playerCount): object
    {
        $leaguesTable = $this->fetchTable('Leagues');
        $usersTable = $this->fetchTable('Users');
        $statsTable = $this->fetchTable('PlayerStatistics');

        $league = $leaguesTable->newEntity([
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 100.00,
            'max_players' => $playerCount,
        ]);

        $leaguesTable->save($league);

        for ($i = 0; $i < $playerCount; $i++) {
            $user = $usersTable->newEntity([
                'email' => "player{$i}@test.com",
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => "Player {$i}",
                'role' => 'player',
                'is_active' => true,
            ]);
            $usersTable->save($user);

            $stats = $statsTable->newEntity([
                'user_id' => $user->id,
                'league_id' => $league->id,
                'total_matches' => 10,
                'matches_won' => $playerCount - $i, // Descending wins
                'total_rounds' => 30,
                'rounds_won' => ($playerCount - $i) * 2,
                'total_throws' => 150,
                'total_points' => ($playerCount - $i) * 100,
            ]);
            $statsTable->save($stats);
        }

        return $league;
    }
}
