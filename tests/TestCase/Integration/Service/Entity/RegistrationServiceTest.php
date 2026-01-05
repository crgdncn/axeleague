<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\RegistrationService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\RegistrationsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class RegistrationServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        RegistrationsFixture::class,
    ];

    protected RegistrationService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new RegistrationService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetRegistrationsReturnsAllForAdmin(): void
    {
        // Arrange
        $league = $this->createLeague();
        $users = $this->getUsers(3);
        $this->createRegistration($league->id, $users[0]->id);
        $this->createRegistration($league->id, $users[1]->id);
        $this->createRegistration($league->id, $users[2]->id);

        $adminUser = (object) ['id' => $users[0]->id, 'role' => 'admin'];

        // Act
        $registrations = $this->service->getRegistrations($adminUser);

        // Assert
        $this->assertIsArray($registrations);
        $this->assertCount(3, $registrations);
    }

    public function testGetRegistrationsFiltersForNonAdmin(): void
    {
        // Arrange
        $league = $this->createLeague();
        $users = $this->getUsers(3);
        $this->createRegistration($league->id, $users[0]->id);
        $this->createRegistration($league->id, $users[1]->id);
        $this->createRegistration($league->id, $users[2]->id);

        $playerUser = (object) ['id' => $users[1]->id, 'role' => 'player'];

        // Act
        $registrations = $this->service->getRegistrations($playerUser);

        // Assert
        $this->assertIsArray($registrations);
        $this->assertCount(1, $registrations);
        foreach ($registrations as $registration) {
            $this->assertEquals($playerUser->id, $registration->user_id);
        }
    }

    public function testCreateRegistrationSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $users = $this->getUsers(1);

        // Act
        $registration = $this->service->createRegistration(
            userId: $users[0]->id,
            leagueId: $league->id,
            amount: 50.00,
            status: 'pending',
        );

        // Assert
        $this->assertNotNull($registration->id);
        $this->assertEquals($users[0]->id, $registration->user_id);
        $this->assertEquals('pending', $registration->status);
        $this->assertNotNull($registration->registration_date);
    }


    public function testApproveRegistrationSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $users = $this->getUsers(1);
        $registration = $this->createRegistration($league->id, $users[0]->id, 'pending');

        $leaguesTable = $this->getTableLocator()->get('Leagues');
        $initialEnrolledCount = $leaguesTable->get($league->id)->enrolled_players;

        // Act
        $approvedRegistration = $this->service->approveRegistration($registration->id);

        // Assert
        $this->assertEquals('approved', $approvedRegistration->status);
        $this->assertNotNull($approvedRegistration->approved_date);

        // Check league enrolled count increased (enrolled_players is a virtual field)
        // Need to fetch with registrations to properly calculate the virtual field
        $updatedLeague = $leaguesTable->get($league->id, contain: ['Registrations']);
        $this->assertEquals($initialEnrolledCount + 1, $updatedLeague->enrolled_players);
    }

    public function testApproveRegistrationThrowsExceptionOnInvalidId(): void
    {
        // Arrange
        $invalidRegistrationId = 99999;

        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->approveRegistration($invalidRegistrationId);
    }

    public function testRejectRegistrationSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $users = $this->getUsers(1);
        $registration = $this->createRegistration($league->id, $users[0]->id, 'pending');

        // Act
        $rejectedRegistration = $this->service->rejectRegistration($registration->id);

        // Assert
        $this->assertEquals('rejected', $rejectedRegistration->status);
    }

    public function testRejectRegistrationThrowsExceptionOnInvalidId(): void
    {
        // Arrange
        $invalidRegistrationId = 99999;

        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->rejectRegistration($invalidRegistrationId);
    }

    public function testCreateRegistrationThrowsExceptionOnInvalidData(): void
    {
        // Arrange
        $users = $this->getUsers(1);

        // Assert
        $this->expectException(\RuntimeException::class);

        // Act
        $this->service->createRegistration(
            userId: $users[0]->id,
            leagueId: 99999, // Invalid league
            amount: 50.00,
        );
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
            'enrolled_players' => 0,
        ]);

        $leaguesTable->save($league);

        return $league;
    }

    private function createRegistration(int $leagueId, int $userId, string $status = 'approved'): object
    {
        $registrationsTable = $this->getTableLocator()->get('Registrations');

        $registration = $registrationsTable->newEntity([
            'league_id' => $leagueId,
            'user_id' => $userId,
            'status' => $status,
            'amount' => $this->faker->randomFloat(2, 30, 100),
            'registration_date' => $this->faker->dateTimeThisMonth(),
            'approved_date' => $status === 'approved' ? $this->faker->dateTimeThisMonth() : null,
        ]);

        $registrationsTable->save($registration);

        return $registration;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
