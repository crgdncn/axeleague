<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\StandingsService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\PlayerStatisticsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

/**
 * Integration tests for StandingsService
 *
 * Tests standings calculation and tiebreaker logic with real database
 */
class StandingsServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        PlayerStatisticsFixture::class,
    ];

    private StandingsService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new StandingsService();
    }

    public function testGetLeagueStandingsOrdersByMatchesWon(): void
    {
        // Arrange - Create league with players having different win records
        $league = $this->createLeague();
        $players = $this->createPlayers(4);

        // Create statistics with different matches_won
        $this->createStatistics($league->id, $players[0]->id, 10, 5, 20); // 10 matches, 5 wins
        $this->createStatistics($league->id, $players[1]->id, 10, 8, 25); // 10 matches, 8 wins (best)
        $this->createStatistics($league->id, $players[2]->id, 10, 3, 15); // 10 matches, 3 wins
        $this->createStatistics($league->id, $players[3]->id, 10, 6, 22); // 10 matches, 6 wins

        // Act
        $standings = $this->service->getLeagueStandings($league->id);

        // Assert - Should be ordered by matches_won DESC
        $this->assertCount(4, $standings);
        $this->assertEquals(8, $standings[0]->matches_won); // Player 1
        $this->assertEquals(6, $standings[1]->matches_won); // Player 3
        $this->assertEquals(5, $standings[2]->matches_won); // Player 0
        $this->assertEquals(3, $standings[3]->matches_won); // Player 2

        // Verify positions
        $this->assertEquals(1, $standings[0]->position);
        $this->assertEquals(2, $standings[1]->position);
        $this->assertEquals(3, $standings[2]->position);
        $this->assertEquals(4, $standings[3]->position);
    }

    public function testGetLeagueStandingsAppliesRoundsWonTiebreaker(): void
    {
        // Arrange - Create players with same matches_won but different rounds_won
        $league = $this->createLeague();
        $players = $this->createPlayers(3);

        // All have 5 matches won, but different rounds won
        $this->createStatistics($league->id, $players[0]->id, 10, 5, 12, 200); // 5 wins, 12 rounds
        $this->createStatistics($league->id, $players[1]->id, 10, 5, 15, 250); // 5 wins, 15 rounds (best)
        $this->createStatistics($league->id, $players[2]->id, 10, 5, 10, 180); // 5 wins, 10 rounds

        // Act
        $standings = $this->service->getLeagueStandings($league->id);

        // Assert - Should be ordered by rounds_won when matches_won are equal
        $this->assertCount(3, $standings);
        $this->assertEquals(5, $standings[0]->matches_won);
        $this->assertEquals(15, $standings[0]->rounds_won); // Player 1
        $this->assertEquals(5, $standings[1]->matches_won);
        $this->assertEquals(12, $standings[1]->rounds_won); // Player 0
        $this->assertEquals(5, $standings[2]->matches_won);
        $this->assertEquals(10, $standings[2]->rounds_won); // Player 2
    }

    public function testGetLeagueStandingsAppliesTotalPointsTiebreaker(): void
    {
        // Arrange - Create players with same matches_won and rounds_won but different points
        $league = $this->createLeague();
        $players = $this->createPlayers(3);

        // All have 5 wins and 12 rounds, but different total points
        $this->createStatistics($league->id, $players[0]->id, 10, 5, 12, 200);
        $this->createStatistics($league->id, $players[1]->id, 10, 5, 12, 250); // Highest points
        $this->createStatistics($league->id, $players[2]->id, 10, 5, 12, 180);

        // Act
        $standings = $this->service->getLeagueStandings($league->id);

        // Assert - Should be ordered by total_points when matches_won and rounds_won are equal
        $this->assertCount(3, $standings);
        $this->assertEquals(250, $standings[0]->total_points); // Player 1
        $this->assertEquals(200, $standings[1]->total_points); // Player 0
        $this->assertEquals(180, $standings[2]->total_points); // Player 2
    }

    public function testGetTopParticipantsReturnsCorrectCount(): void
    {
        // Arrange
        $league = $this->createLeague();
        $players = $this->createPlayers(8);

        for ($i = 0; $i < 8; $i++) {
            $this->createStatistics($league->id, $players[$i]->id, 10, 8 - $i, 20 - $i);
        }

        // Act - Request top 5 participants
        $topParticipants = $this->service->getTopParticipants($league->id, 5);

        // Assert
        $this->assertCount(5, $topParticipants);

        // Verify they are the top 5 by wins
        $this->assertEquals(8, $topParticipants[0]->matches_won);
        $this->assertEquals(7, $topParticipants[1]->matches_won);
        $this->assertEquals(6, $topParticipants[2]->matches_won);
        $this->assertEquals(5, $topParticipants[3]->matches_won);
        $this->assertEquals(4, $topParticipants[4]->matches_won);

        // Verify seed positions
        $this->assertEquals(1, $topParticipants[0]->seed_position);
        $this->assertEquals(2, $topParticipants[1]->seed_position);
        $this->assertEquals(3, $topParticipants[2]->seed_position);
        $this->assertEquals(4, $topParticipants[3]->seed_position);
        $this->assertEquals(5, $topParticipants[4]->seed_position);
    }

    public function testGetTopParticipantsExcludesSpecifiedUsers(): void
    {
        // Arrange
        $league = $this->createLeague();
        $players = $this->createPlayers(5);

        for ($i = 0; $i < 5; $i++) {
            $this->createStatistics($league->id, $players[$i]->id, 10, 5 - $i, 20 - $i);
        }

        // Act - Request top 3, excluding the top player
        $topParticipants = $this->service->getTopParticipants(
            $league->id,
            3,
            [$players[0]->id], // Exclude the top player
        );

        // Assert
        $this->assertCount(3, $topParticipants);

        // Should get players 1, 2, 3 (skipping player 0)
        $this->assertEquals(4, $topParticipants[0]->matches_won); // Player 1
        $this->assertEquals(3, $topParticipants[1]->matches_won); // Player 2
        $this->assertEquals(2, $topParticipants[2]->matches_won); // Player 3

        // Excluded player should not be in results
        foreach ($topParticipants as $participant) {
            $this->assertNotEquals($players[0]->id, $participant->user_id);
        }
    }

    public function testHasMinimumParticipantsReturnsTrueWhenSufficient(): void
    {
        // Arrange
        $league = $this->createLeague();
        $players = $this->createPlayers(8);

        for ($i = 0; $i < 8; $i++) {
            $this->createStatistics($league->id, $players[$i]->id, 10, $i, 20);
        }

        // Act & Assert
        $this->assertTrue($this->service->hasMinimumParticipants($league->id, 5));
        $this->assertTrue($this->service->hasMinimumParticipants($league->id, 8));
    }

    public function testHasMinimumParticipantsReturnsFalseWhenInsufficient(): void
    {
        // Arrange
        $league = $this->createLeague();
        $players = $this->createPlayers(3);

        for ($i = 0; $i < 3; $i++) {
            $this->createStatistics($league->id, $players[$i]->id, 10, $i, 20);
        }

        // Act & Assert
        $this->assertFalse($this->service->hasMinimumParticipants($league->id, 5));
        $this->assertTrue($this->service->hasMinimumParticipants($league->id, 3));
        $this->assertTrue($this->service->hasMinimumParticipants($league->id, 2));
    }

    public function testGetPlayerPositionReturnsCorrectPosition(): void
    {
        // Arrange
        $league = $this->createLeague();
        $players = $this->createPlayers(5);

        // Create statistics in specific order
        $this->createStatistics($league->id, $players[0]->id, 10, 8, 20); // Position 1
        $this->createStatistics($league->id, $players[1]->id, 10, 6, 20); // Position 2
        $this->createStatistics($league->id, $players[2]->id, 10, 4, 20); // Position 3
        $this->createStatistics($league->id, $players[3]->id, 10, 2, 20); // Position 4
        $this->createStatistics($league->id, $players[4]->id, 10, 1, 20); // Position 5

        // Act & Assert
        $this->assertEquals(1, $this->service->getPlayerPosition($league->id, $players[0]->id));
        $this->assertEquals(2, $this->service->getPlayerPosition($league->id, $players[1]->id));
        $this->assertEquals(3, $this->service->getPlayerPosition($league->id, $players[2]->id));
        $this->assertEquals(4, $this->service->getPlayerPosition($league->id, $players[3]->id));
        $this->assertEquals(5, $this->service->getPlayerPosition($league->id, $players[4]->id));
    }

    public function testGetPlayerPositionReturnsNullForNonExistentPlayer(): void
    {
        // Arrange
        $league = $this->createLeague();

        // Act
        $position = $this->service->getPlayerPosition($league->id, 99999);

        // Assert
        $this->assertNull($position);
    }

    // Helper methods

    private function createLeague(): object
    {
        $leaguesTable = $this->fetchTable('Leagues');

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

        $leaguesTable->save($league);

        return $league;
    }

    private function createPlayers(int $count): array
    {
        $usersTable = $this->fetchTable('Users');
        $players = [];

        for ($i = 0; $i < $count; $i++) {
            $player = $usersTable->newEntity([
                'email' => "player{$i}@test.com",
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => "Player {$i}",
                'role' => 'player',
                'is_active' => true,
            ]);

            $usersTable->save($player);
            $players[] = $player;
        }

        return $players;
    }

    private function createStatistics(
        int $leagueId,
        int $userId,
        int $totalMatches,
        int $matchesWon,
        int $roundsWon,
        int $totalPoints = 500,
    ): void {
        $statsTable = $this->fetchTable('PlayerStatistics');

        $stats = $statsTable->newEntity([
            'user_id' => $userId,
            'league_id' => $leagueId,
            'total_matches' => $totalMatches,
            'matches_won' => $matchesWon,
            'total_rounds' => $totalMatches * 3,
            'rounds_won' => $roundsWon,
            'total_throws' => $totalMatches * 15,
            'total_points' => $totalPoints,
        ]);

        $statsTable->save($stats);
    }
}
