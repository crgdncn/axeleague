<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\BracketService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\TournamentBracketsFixture;
use App\Test\Fixture\TournamentParticipantsFixture;
use App\Test\Fixture\TournamentsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

/**
 * Integration tests for BracketService
 *
 * Tests bracket generation and advancement with real database operations
 */
class BracketServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        TournamentsFixture::class,
        TournamentParticipantsFixture::class,
        TournamentBracketsFixture::class,
    ];

    private BracketService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new BracketService();
    }

    public function testGenerateDoubleEliminationBracketForEightParticipants(): void
    {
        // Arrange
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 8);

        // Act
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        // Assert bracket structure
        $this->assertArrayHasKey('winners', $bracket);
        $this->assertArrayHasKey('losers', $bracket);
        $this->assertArrayHasKey('structure', $bracket);

        // Verify structure for 8 participants (no byes)
        $this->assertEquals(8, $bracket['structure']['bracket_size']);
        $this->assertEquals(0, $bracket['structure']['bye_count']);
        $this->assertEquals(3, $bracket['structure']['winners_rounds']); // 8 -> 4 -> 2 -> 1

        // Verify winners bracket was created in database
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $winnersBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
            ])
            ->toArray();

        // Winners bracket: Round 1 = 4 matches, Round 2 = 2 matches, Round 3 = 1 match = 7 total
        $this->assertCount(7, $winnersBrackets);

        // Verify first round has all participants assigned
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
            $this->assertFalse($bracket->is_bye);
        }

        // Verify losers bracket was created
        $losersBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'losers',
            ])
            ->toArray();

        $this->assertGreaterThan(0, count($losersBrackets), 'Losers bracket should exist');
    }

    public function testGenerateDoubleEliminationBracketWithByes(): void
    {
        // Arrange - 5 participants requires 8 bracket size, so 3 byes
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 5);

        // Act
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        // Assert
        $this->assertEquals(8, $bracket['structure']['bracket_size']);
        $this->assertEquals(3, $bracket['structure']['bye_count']);

        // Verify byes in database
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $byeBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'is_bye' => true,
            ])
            ->toArray();

        $this->assertCount(3, $byeBrackets, 'Should have 3 bye matches for 5 participants');

        // Verify bye brackets have correct structure
        foreach ($byeBrackets as $byeBracket) {
            $this->assertNotNull($byeBracket->participant1_id, 'Bye should have participant1 (seed receiving bye)');
            $this->assertNull($byeBracket->participant2_id, 'Bye should not have participant2');
            $this->assertEquals($byeBracket->participant1_id, $byeBracket->winner_id, 'Bye winner should be participant1');
            $this->assertTrue($byeBracket->is_complete, 'Bye should be marked complete');
        }

        // Verify non-bye matches
        $nonByeBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
                'is_bye' => false,
            ])
            ->toArray();

        $this->assertCount(1, $nonByeBrackets, 'Should have 1 actual match in round 1 for 5 participants');
    }

    public function testGenerateDoubleEliminationBracketForTwelveParticipants(): void
    {
        // Arrange - 12 participants requires 16 bracket size, so 4 byes
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 12);

        // Act
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        // Assert
        $this->assertEquals(16, $bracket['structure']['bracket_size']);
        $this->assertEquals(4, $bracket['structure']['bye_count']);
        $this->assertEquals(4, $bracket['structure']['winners_rounds']); // 16 -> 8 -> 4 -> 2 -> 1

        // Verify 4 byes created
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $byeCount = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'is_bye' => true,
            ])
            ->count();

        $this->assertEquals(4, $byeCount);

        // Verify 8 actual matches in round 1 (12 participants - 4 with byes = 8 playing)
        $round1Matches = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
                'is_bye' => false,
            ])
            ->count();

        $this->assertEquals(4, $round1Matches, 'Should have 4 actual matches in round 1');
    }

    public function testBracketSeedingFollowsStandardTournamentFormat(): void
    {
        // Arrange
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 8);

        // Act
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        // Assert - Verify standard seeding (1v8, 2v7, 3v6, 4v5)
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $participantsTable = $this->fetchTable('TournamentParticipants');

        $round1Brackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
            ])
            ->orderBy(['match_number' => 'ASC'])
            ->toArray();

        // Get seed positions for each bracket
        foreach ($round1Brackets as $bracket) {
            $p1 = $participantsTable->get($bracket->participant1_id);
            $p2 = $participantsTable->get($bracket->participant2_id);

            // Standard tournament seeding: sum of seeds in each match should equal bracket_size + 1
            // 1v8=9, 2v7=9, 3v6=9, 4v5=9
            $seedSum = $p1->seed_position + $p2->seed_position;
            $this->assertEquals(9, $seedSum, "Seeds {$p1->seed_position} and {$p2->seed_position} should sum to 9");
        }
    }

    public function testAdvanceWinnerUpdatesWinnersBracket(): void
    {
        // Arrange
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 4);
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $round1Bracket = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
            ])
            ->first();

        // Act - Advance winner
        $this->service->advanceWinner($round1Bracket->id, $round1Bracket->participant1_id);

        // Assert - Verify bracket updated
        $updatedBracket = $bracketsTable->get($round1Bracket->id);
        $this->assertEquals($round1Bracket->participant1_id, $updatedBracket->winner_id);
        $this->assertTrue($updatedBracket->is_complete);

        // Verify next bracket received winner
        if ($updatedBracket->feeds_to_bracket_id) {
            $nextBracket = $bracketsTable->get($updatedBracket->feeds_to_bracket_id);
            $this->assertTrue(
                $nextBracket->participant1_id === $round1Bracket->participant1_id
                || $nextBracket->participant2_id === $round1Bracket->participant1_id,
                'Winner should advance to next bracket',
            );
        }
    }

    public function testAdvanceLoserUpdatesLosersBracket(): void
    {
        // Arrange
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 4);
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $round1Bracket = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
            ])
            ->first();

        // Act - Advance winner (which creates a loser)
        $loserId = $round1Bracket->participant2_id;
        $this->service->advanceWinner($round1Bracket->id, $round1Bracket->participant1_id);
        $this->service->advanceLoser($round1Bracket->id, $loserId);

        // Assert - Verify loser moved to losers bracket
        $updatedBracket = $bracketsTable->get($round1Bracket->id);
        $this->assertEquals($loserId, $updatedBracket->loser_id);

        if ($updatedBracket->loser_feeds_to_bracket_id) {
            $losersBracket = $bracketsTable->get($updatedBracket->loser_feeds_to_bracket_id);
            $this->assertEquals('losers', $losersBracket->bracket_type);
            $this->assertTrue(
                $losersBracket->participant1_id === $loserId
                || $losersBracket->participant2_id === $loserId,
                'Loser should advance to losers bracket',
            );
        }
    }

    public function testAdvanceWinnerFillsParticipant2SlotWhenParticipant1Filled(): void
    {
        // Arrange
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 4);
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        $bracketsTable = $this->fetchTable('TournamentBrackets');

        // Get two round 1 brackets that feed into the same round 2 bracket
        $round1Brackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
            ])
            ->orderBy(['match_number' => 'ASC'])
            ->toArray();

        $this->assertCount(2, $round1Brackets, 'Should have 2 round 1 brackets for 4 participants');

        // Verify both feed to the same next bracket
        $this->assertEquals(
            $round1Brackets[0]->feeds_to_bracket_id,
            $round1Brackets[1]->feeds_to_bracket_id,
            'Both round 1 brackets should feed to same round 2 bracket',
        );

        $nextBracketId = $round1Brackets[0]->feeds_to_bracket_id;

        // Act - Advance first winner (fills participant1_id)
        $this->service->advanceWinner($round1Brackets[0]->id, $round1Brackets[0]->participant1_id);

        // Act - Advance second winner (should fill participant2_id - this covers line 296)
        $this->service->advanceWinner($round1Brackets[1]->id, $round1Brackets[1]->participant1_id);

        // Assert - Both participants should be in the next bracket
        $nextBracket = $bracketsTable->get($nextBracketId);
        $this->assertNotNull($nextBracket->participant1_id, 'Participant1 should be filled');
        $this->assertNotNull($nextBracket->participant2_id, 'Participant2 should be filled');
        $this->assertEquals($round1Brackets[0]->participant1_id, $nextBracket->participant1_id);
        $this->assertEquals($round1Brackets[1]->participant1_id, $nextBracket->participant2_id);
    }

    public function testAdvanceLoserFillsParticipant2SlotWhenParticipant1Filled(): void
    {
        // Arrange - Manually create scenario where two brackets feed to same losers bracket
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 4);

        $bracketsTable = $this->fetchTable('TournamentBrackets');

        // Create a losers bracket that will receive from two winners brackets
        $losersBracket = $bracketsTable->newEntity([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'losers',
            'round_number' => 1,
            'match_number' => 1,
        ]);
        $bracketsTable->save($losersBracket);

        // Create two winners brackets that both feed to the same losers bracket
        $winnersBracket1 = $bracketsTable->newEntity([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'winners',
            'round_number' => 2,
            'match_number' => 1,
            'participant1_id' => $participants[0]->id,
            'participant2_id' => $participants[1]->id,
            'loser_feeds_to_bracket_id' => $losersBracket->id, // Both feed to same bracket
        ]);
        $bracketsTable->save($winnersBracket1);

        $winnersBracket2 = $bracketsTable->newEntity([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'winners',
            'round_number' => 2,
            'match_number' => 2,
            'participant1_id' => $participants[2]->id,
            'participant2_id' => $participants[3]->id,
            'loser_feeds_to_bracket_id' => $losersBracket->id, // Both feed to same bracket
        ]);
        $bracketsTable->save($winnersBracket2);

        // Act - Advance first loser (fills participant1_id in losers bracket)
        $this->service->advanceWinner($winnersBracket1->id, $participants[0]->id);
        $this->service->advanceLoser($winnersBracket1->id, $participants[1]->id);

        // Verify first loser filled participant1_id
        $losersBracket = $bracketsTable->get($losersBracket->id);
        $this->assertNotNull($losersBracket->participant1_id, 'First loser should fill participant1_id');
        $this->assertEquals($participants[1]->id, $losersBracket->participant1_id);
        $this->assertNull($losersBracket->participant2_id, 'Participant2 should still be null');

        // Act - Advance second loser (should fill participant2_id - LINE 327)
        $this->service->advanceWinner($winnersBracket2->id, $participants[2]->id);
        $this->service->advanceLoser($winnersBracket2->id, $participants[3]->id);

        // Assert - Both participants should now be filled in the losers bracket
        $updatedLosersBracket = $bracketsTable->get($losersBracket->id);
        $this->assertNotNull($updatedLosersBracket->participant1_id, 'Participant1 should be filled');
        $this->assertNotNull($updatedLosersBracket->participant2_id, 'Participant2 should be filled (line 327)');
        $this->assertEquals($participants[1]->id, $updatedLosersBracket->participant1_id);
        $this->assertEquals($participants[3]->id, $updatedLosersBracket->participant2_id);
    }

    public function testBracketLinkingCreatesProperAdvancementPaths(): void
    {
        // Arrange
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 8);

        // Act
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        // Assert - Verify winners brackets have advancement paths
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $winnersBracketsForCheck = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
            ])
            ->toArray();

        foreach ($winnersBracketsForCheck as $bracket) {
            // Skip finals bracket (no next bracket)
            if ($bracket->round_number === 3) {
                continue;
            }

            // Non-bye, non-final brackets should have feeds_to_bracket_id
            if (!$bracket->is_bye) {
                $this->assertNotNull(
                    $bracket->feeds_to_bracket_id,
                    "Winners bracket {$bracket->id} (round {$bracket->round_number}) should have feeds_to_bracket_id",
                );
            }
        }

        // Verify some round 1 winners brackets have loser paths
        $round1WinnersBrackets = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
                'round_number' => 1,
                'is_bye' => false,
            ])
            ->toArray();

        $bracketsWithLoserPaths = 0;
        foreach ($round1WinnersBrackets as $bracket) {
            if ($bracket->loser_feeds_to_bracket_id !== null) {
                $bracketsWithLoserPaths++;
            }
        }

        $this->assertGreaterThan(
            0,
            $bracketsWithLoserPaths,
            'At least some round 1 winners brackets should have loser paths',
        );
    }

    public function testGenerateBracketForTwoParticipants(): void
    {
        // Arrange - Minimum tournament size
        $tournament = $this->createTournament();
        $participants = $this->createParticipants($tournament->id, 2);

        // Act
        $bracket = $this->service->generateDoubleEliminationBracket($participants, $tournament->id);

        // Assert
        $this->assertEquals(2, $bracket['structure']['bracket_size']);
        $this->assertEquals(0, $bracket['structure']['bye_count']);
        $this->assertEquals(1, $bracket['structure']['winners_rounds']);

        // Verify only 1 winners bracket match created
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $winnersCount = $bracketsTable->find()
            ->where([
                'tournament_id' => $tournament->id,
                'bracket_type' => 'winners',
            ])
            ->count();

        $this->assertEquals(1, $winnersCount);
    }

    // Helper methods

    private function createTournament(): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');
        $leaguesTable = $this->fetchTable('Leagues');

        // Create a league first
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
            'max_players' => 20,
        ]);

        if (!$leaguesTable->save($league)) {
            throw new \RuntimeException('Failed to save league: ' . print_r($league->getErrors(), true));
        }

        $tournament = $tournamentsTable->newEntity([
            'league_id' => $league->id,
            'max_participants' => 16,
            'actual_participants' => 8,
            'status' => 'pending',
        ]);

        if (!$tournamentsTable->save($tournament)) {
            throw new \RuntimeException('Failed to save tournament: ' . print_r($tournament->getErrors(), true));
        }

        return $tournament;
    }

    private function createParticipants(int $tournamentId, int $count): array
    {
        $participantsTable = $this->fetchTable('TournamentParticipants');
        $usersTable = $this->fetchTable('Users');

        $participants = [];

        for ($i = 1; $i <= $count; $i++) {
            // Create user
            $user = $usersTable->newEntity([
                'email' => "participant{$i}@test.com",
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => "Participant {$i}",
                'role' => 'player',
                'is_active' => true,
            ]);
            $usersTable->save($user);

            // Create participant
            $participant = $participantsTable->newEntity([
                'tournament_id' => $tournamentId,
                'user_id' => $user->id,
                'seed_position' => $i,
                'is_absent' => false,
            ]);
            $participantsTable->save($participant);

            $participants[] = $participant;
        }

        return $participants;
    }
}
