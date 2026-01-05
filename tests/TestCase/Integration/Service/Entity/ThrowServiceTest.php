<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\ThrowService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RoundsFixture;
use App\Test\Fixture\RoundVersionsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\ThrowsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;

class ThrowServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        MatchesFixture::class,
        RoundsFixture::class,
        ThrowsFixture::class,
        RoundVersionsFixture::class,
    ];

    protected ThrowService $service;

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

    public function testCorrectThrowSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'in_progress');
        $round = $this->createRound($match->id, 1, false);
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Act
        $result = $this->service->correctThrow($throw->id, 'bullseye', false, $user);

        // Assert
        $this->assertEquals($throw->id, $result->id);
        $this->assertEquals('bullseye', $result->target_zone);
        $this->assertEquals('outer', $result->original_target_zone);
        $this->assertEquals(3, $result->original_points);
        $this->assertTrue($result->is_corrected);
        $this->assertNotNull($result->corrected_at);
    }

    public function testCorrectThrowThrowsExceptionForCompletedRound(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'in_progress');
        $round = $this->createRound($match->id, 1, true); // Complete round
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Cannot correct throws in completed rounds');

        // Act
        $this->service->correctThrow($throw->id, 'bullseye', false, $user);
    }

    public function testCorrectThrowThrowsExceptionForNonInProgressMatch(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'scheduled');
        $round = $this->createRound($match->id, 1, false);
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Assert
        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Cannot correct throws in matches that are not in progress');

        // Act
        $this->service->correctThrow($throw->id, 'bullseye', false, $user);
    }

    public function testAdminCorrectThrowSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'completed');
        $round = $this->createRound($match->id, 1, true);
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $admin = (object) ['id' => $users[0]->id, 'role' => 'admin'];

        // Act
        $result = $this->service->adminCorrectThrow($throw->id, 'bullseye', false, $admin);

        // Assert
        $this->assertEquals($throw->id, $result->id);
        $this->assertEquals('bullseye', $result->target_zone);
        $this->assertEquals('outer', $result->original_target_zone);
        $this->assertEquals(3, $result->original_points);
        $this->assertTrue($result->is_corrected);
        $this->assertEquals($admin->id, $result->corrected_by);
        $this->assertNotNull($result->corrected_at);
    }

    public function testAdminCorrectThrowWorksOnCompletedRounds(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'completed');
        $round = $this->createRound($match->id, 1, true);
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $admin = (object) ['id' => $users[0]->id, 'role' => 'admin'];

        // Act
        $result = $this->service->adminCorrectThrow($throw->id, 'middle', false, $admin);

        // Assert
        $this->assertEquals('middle', $result->target_zone);
        $this->assertTrue($result->is_corrected);
    }

    public function testDeleteThrowSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'in_progress');
        $round = $this->createRound($match->id, 1, false);
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Act
        $result = $this->service->deleteThrow($throw->id, $user);

        // Assert
        $this->assertTrue($result);

        // Verify throw was deleted
        $throwsTable = $this->getTableLocator()->get('Throws');
        $throwExists = $throwsTable->exists(['id' => $throw->id]);
        $this->assertFalse($throwExists);
    }

    public function testDeleteThrowThrowsExceptionForCompletedRound(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id, 'in_progress');
        $round = $this->createRound($match->id, 1, true); // Complete round
        $throw = $this->createThrow($round->id, $users[0]->id, 'outer', false, 3);

        $user = (object) ['id' => $users[0]->id, 'role' => 'player'];

        // Assert
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Cannot delete throws from completed rounds');

        // Act
        $this->service->deleteThrow($throw->id, $user);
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

    private function createWeek(int $leagueId, int $weekNumber): object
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

    private function createMatch(int $leagueId, int $weekId, int $player1Id, int $player2Id, string $status): object
    {
        $matchesTable = $this->getTableLocator()->get('Matches');

        $match = $matchesTable->newEntity([
            'league_id' => $leagueId,
            'week_id' => $weekId,
            'player1_id' => $player1Id,
            'player2_id' => $player2Id,
            'match_order' => 1,
            'status' => $status,
        ]);

        $matchesTable->save($match);

        return $match;
    }

    private function createRound(int $matchId, int $roundNumber, bool $isComplete): object
    {
        $roundsTable = $this->getTableLocator()->get('Rounds');

        $round = $roundsTable->newEntity([
            'match_id' => $matchId,
            'round_number' => $roundNumber,
            'is_complete' => $isComplete,
            'is_tiebreak' => false,
            'player1_score' => 0,
            'player2_score' => 0,
            'current_version' => 1,
        ]);

        $roundsTable->save($round);

        return $round;
    }

    private function createThrow(
        int $roundId,
        int $playerId,
        string $targetZone,
        bool $isClutchAttempt,
        int $points,
    ): object {
        $throwsTable = $this->getTableLocator()->get('Throws');

        $throw = $throwsTable->newEntity([
            'round_id' => $roundId,
            'player_id' => $playerId,
            'throw_number' => 1,
            'target_zone' => $targetZone,
            'is_clutch_attempt' => $isClutchAttempt,
            'points' => $points,
            'is_corrected' => false,
        ]);

        $throwsTable->save($throw);

        return $throw;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
