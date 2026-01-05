<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\QuickRegisterService;
use App\Service\Entity\RegistrationService;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for QuickRegisterService
 */
class QuickRegisterServiceTest extends TestCase
{
    private QuickRegisterService $service;
    private RegistrationService|MockObject $registrationService;

    public function setUp(): void
    {
        parent::setUp();
        $this->registrationService = $this->createMock(RegistrationService::class);
        $this->service = new QuickRegisterService($this->registrationService);
    }

    public function tearDown(): void
    {
        unset($this->service, $this->registrationService);
        parent::tearDown();
    }

    public function testQuickRegisterWithNewUser(): void
    {
        // Arrange
        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'newEntity', 'save']);

        /** @var \App\Model\Table\LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find', 'get']);

        // Mock users query (user does not exist)
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'newuser@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null); // User doesn't exist

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Mock user creation
        $newUser = new Entity(['id' => 99, 'email' => 'newuser@example.com', 'name' => 'New User']);

        $usersTable->expects($this->once())
            ->method('newEntity')
            ->with($this->callback(function ($data) {
                return $data['email'] === 'newuser@example.com'
                    && $data['name'] === 'New User'
                    && $data['password'] === 'WalkIn2024!'
                    && $data['role'] === 'player'
                    && $data['is_active'] === true
                    && $data['email_verified'] === true
                    && $data['must_change_password'] === true;
            }))
            ->willReturn($newUser);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($newUser)
            ->willReturn($newUser);

        // Mock registration check (no existing registration)
        $registrationCheckQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $registrationCheckQuery->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => 99,
                'league_id' => 10,
            ])
            ->willReturnSelf();

        $registrationCheckQuery->expects($this->once())
            ->method('first')
            ->willReturn(null); // No existing registration

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationCheckQuery);

        // Mock league
        $league = new Entity(['id' => 10, 'cost' => 100.00]);
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(10)
            ->willReturn($league);

        // Mock registration creation
        $registration = new Entity(['id' => 1, 'user_id' => 99, 'league_id' => 10]);
        $this->registrationService->expects($this->once())
            ->method('createRegistration')
            ->with(99, 10, 100.00, 'pending')
            ->willReturn($registration);

        // Mock registration reload
        $fullRegistration = new Entity([
            'id' => 1,
            'user_id' => 99,
            'league_id' => 10,
        ]);

        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($fullRegistration);

        $this->getTableLocator()->set('Users', $usersTable);
        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->quickRegister('newuser@example.com', 'New User', 10, false);

        // Assert
        $this->assertArrayHasKey('registration', $result);
        $this->assertArrayHasKey('is_new_user', $result);
        $this->assertArrayHasKey('temporary_password', $result);
        $this->assertTrue($result['is_new_user']);
        $this->assertEquals('WalkIn2024!', $result['temporary_password']);
    }

    public function testQuickRegisterWithExistingUser(): void
    {
        // Arrange
        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        /** @var \App\Model\Table\LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find', 'get']);

        // Mock users query (user exists)
        $existingUser = new Entity(['id' => 50, 'email' => 'existing@example.com', 'name' => 'Existing User']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'existing@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($existingUser);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Mock registration check (no existing registration)
        $registrationCheckQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $registrationCheckQuery->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => 50,
                'league_id' => 10,
            ])
            ->willReturnSelf();

        $registrationCheckQuery->expects($this->once())
            ->method('first')
            ->willReturn(null); // No existing registration

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationCheckQuery);

        // Mock league
        $league = new Entity(['id' => 10, 'cost' => 100.00]);
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(10)
            ->willReturn($league);

        // Mock registration creation
        $registration = new Entity(['id' => 2, 'user_id' => 50, 'league_id' => 10]);
        $this->registrationService->expects($this->once())
            ->method('createRegistration')
            ->with(50, 10, 100.00, 'approved')
            ->willReturn($registration);

        // Mock registration reload
        $fullRegistration = new Entity(['id' => 2]);
        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(2, $this->anything())
            ->willReturn($fullRegistration);

        $this->getTableLocator()->set('Users', $usersTable);
        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->quickRegister('existing@example.com', 'Different Name', 10, true);

        // Assert
        $this->assertFalse($result['is_new_user']);
    }

    public function testQuickRegisterThrowsExceptionWhenUserCreationFails(): void
    {
        // Arrange
        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'newEntity', 'save']);

        // Mock users query (user does not exist)
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $newUser = new Entity(['email' => 'test@example.com']);
        $usersTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($newUser);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($newUser)
            ->willReturn(false); // Save fails

        $this->getTableLocator()->set('Users', $usersTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create user account');

        // Act
        $this->service->quickRegister('test@example.com', 'Test User', 10, false);
    }

    public function testQuickRegisterThrowsExceptionWhenUserAlreadyRegistered(): void
    {
        // Arrange
        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        // Mock existing user
        $existingUser = new Entity(['id' => 50, 'email' => 'existing@example.com', 'name' => 'Existing User']);

        $userQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $userQuery->expects($this->once())
            ->method('where')
            ->with(['email' => 'existing@example.com'])
            ->willReturnSelf();

        $userQuery->expects($this->once())
            ->method('first')
            ->willReturn($existingUser);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($userQuery);

        // Mock existing registration
        $existingRegistration = new Entity(['id' => 1, 'user_id' => 50, 'league_id' => 10]);

        $registrationQuery = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $registrationQuery->expects($this->once())
            ->method('where')
            ->with([
                'user_id' => 50,
                'league_id' => 10,
            ])
            ->willReturnSelf();

        $registrationQuery->expects($this->once())
            ->method('first')
            ->willReturn($existingRegistration);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationQuery);

        $this->getTableLocator()->set('Users', $usersTable);
        $this->getTableLocator()->set('Registrations', $registrationsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('This player is already registered for this league');

        // Act
        $this->service->quickRegister('existing@example.com', 'Existing User', 10, false);
    }
}
