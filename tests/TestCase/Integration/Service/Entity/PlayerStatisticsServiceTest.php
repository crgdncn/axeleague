<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\PlayerStatisticsService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\PlayerStatisticsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class PlayerStatisticsServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        PlayerStatisticsFixture::class,
    ];

    protected PlayerStatisticsService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new PlayerStatisticsService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetPlayerStatisticsForOwnStats(): void
    {
        // Arrange
        $users = $this->getUsers(1);
        $league = $this->createLeague();
        $this->createPlayerStatistics($users[0]->id, $league->id);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Act
        $stats = $this->service->getPlayerStatistics($users[0]->id, null, $user);

        // Assert
        $this->assertIsArray($stats);
        $this->assertNotEmpty($stats);
    }

    public function testGetPlayerStatisticsForAdminViewingOthers(): void
    {
        // Arrange
        $users = $this->getUsers(2);
        $league = $this->createLeague();
        $this->createPlayerStatistics($users[1]->id, $league->id);

        $admin = (object) ['id' => $users[0]->id, 'role' => 'admin'];

        // Act
        $stats = $this->service->getPlayerStatistics($users[1]->id, null, $admin);

        // Assert
        $this->assertIsArray($stats);
        $this->assertNotEmpty($stats);
    }

    public function testGetPlayerStatisticsThrowsExceptionForNonAdminViewingOthers(): void
    {
        // Arrange
        $users = $this->getUsers(2);
        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Forbidden');

        // Act
        $this->service->getPlayerStatistics($users[1]->id, null, $user);
    }

    public function testGetPlayerStatisticsFiltersByLeague(): void
    {
        // Arrange
        $users = $this->getUsers(1);
        $league1 = $this->createLeague();
        $league2 = $this->createLeague();
        $this->createPlayerStatistics($users[0]->id, $league1->id);
        $this->createPlayerStatistics($users[0]->id, $league2->id);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Act
        $stats = $this->service->getPlayerStatistics($users[0]->id, $league1->id, $user);

        // Assert
        $this->assertCount(1, $stats);
        $this->assertEquals($league1->id, $stats[0]->league_id);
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

    private function createPlayerStatistics(int $userId, int $leagueId): object
    {
        $statsTable = $this->getTableLocator()->get('PlayerStatistics');

        $stats = $statsTable->newEntity([
            'user_id' => $userId,
            'league_id' => $leagueId,
            'total_matches_played' => $this->faker->numberBetween(1, 20),
            'total_matches_won' => $this->faker->numberBetween(0, 10),
            'total_rounds_played' => $this->faker->numberBetween(1, 60),
            'total_rounds_won' => $this->faker->numberBetween(0, 30),
            'total_throws' => $this->faker->numberBetween(1, 300),
            'total_points' => $this->faker->numberBetween(0, 1500),
            'average_points_per_throw' => $this->faker->randomFloat(2, 0, 10),
            'bullseyes' => $this->faker->numberBetween(0, 50),
            'clutches_hit' => $this->faker->numberBetween(0, 30),
        ]);

        $statsTable->save($stats);

        return $stats;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
