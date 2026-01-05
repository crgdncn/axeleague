<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\RegistrationService;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for RegistrationService
 */
class RegistrationServiceTest extends TestCase
{
    private RegistrationService $service;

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

    public function testApproveRegistrationSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get', 'save']);

        $league = new Entity([
            'id' => 1,
            'enrolled_players' => 5,
        ]);

        $registration = new Entity([
            'id' => 1,
            'status' => 'pending',
            'league_id' => 1,
        ]);
        $registration->league = $league;

        // Configure mocks
        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->status === 'approved'
                    && $savedEntity->approved_date !== null;
            }))
            ->willReturn($registration);

        // Note: enrolled_players is now a virtual field, league no longer needs to be saved

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->approveRegistration(1);

        // Assert
        $this->assertEquals('approved', $result->status);
    }

    public function testRejectRegistrationSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get', 'save']);

        $registration = new Entity([
            'id' => 1,
            'status' => 'pending',
        ]);

        // Configure mock to get registration
        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($registration);

        // Configure mock to verify status is set to rejected
        $registrationsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->status === 'rejected';
            }))
            ->willReturn($registration);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->rejectRegistration(1);

        // Assert
        $this->assertEquals('rejected', $result->status);
    }

    public function testGetRegistrationsForAdmin(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        $admin = (object) ['id' => 1, 'role' => 'admin'];
        $reg1 = new Entity(['id' => 1, 'user_id' => 2]);
        $reg2 = new Entity(['id' => 2, 'user_id' => 3]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users', 'Leagues'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$reg1, $reg2]);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->getRegistrations($admin);

        // Assert
        $this->assertCount(2, $result);
    }

    public function testGetRegistrationsForNonAdminFiltersByUser(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        $user = (object) ['id' => 5, 'role' => 'player'];
        $reg1 = new Entity(['id' => 1, 'user_id' => 5]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users', 'Leagues'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with(['Registrations.user_id' => 5])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$reg1]);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->getRegistrations($user);

        // Assert
        $this->assertCount(1, $result);
    }

    public function testCreateRegistrationSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['newEntity', 'save']);

        $expectedData = [
            'user_id' => 5,
            'league_id' => 10,
            'amount' => 50.0,
            'status' => 'pending',
            'registration_date' => $this->isInstanceOf(DateTime::class),
        ];

        $registration = new Entity(['id' => 1, 'user_id' => 5, 'league_id' => 10]);

        $registrationsTable->expects($this->once())
            ->method('newEntity')
            ->with($this->callback(function ($entityData) {
                return $entityData['user_id'] === 5
                    && $entityData['league_id'] === 10
                    && $entityData['amount'] === 50.0
                    && $entityData['status'] === 'pending'
                    && isset($entityData['registration_date'])
                    && $entityData['registration_date'] instanceof DateTime;
            }))
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('save')
            ->with($registration)
            ->willReturn($registration);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->createRegistration(
            userId: 5,
            leagueId: 10,
            amount: 50.0,
            status: 'pending',
        );

        // Assert
        $this->assertInstanceOf(Entity::class, $result);
    }

    public function testCreateRegistrationThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['newEntity', 'save']);

        $registration = new Entity(['user_id' => 5, 'league_id' => 10]);

        $registrationsTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('save')
            ->with($registration)
            ->willReturn(false);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create registration');

        // Act
        $this->service->createRegistration(
            userId: 5,
            leagueId: 10,
            amount: 50.0,
        );
    }

    public function testApproveRegistrationThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get', 'save']);

        $league = new Entity(['id' => 1, 'enrolled_players' => 5]);
        $registration = new Entity(['id' => 1, 'status' => 'pending', 'league_id' => 1]);
        $registration->league = $league;

        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('save')
            ->with($registration)
            ->willReturn(false);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to approve registration');

        // Act
        $this->service->approveRegistration(1);
    }

    public function testRejectRegistrationThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get', 'save']);

        $registration = new Entity(['id' => 1, 'status' => 'pending']);

        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('save')
            ->with($registration)
            ->willReturn(false);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to reject registration');

        // Act
        $this->service->rejectRegistration(1);
    }

    public function testGetRegistrationThrowsExceptionForInvalidId(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get']);

        // Configure mock to throw exception
        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(99999, $this->anything())
            ->willThrowException(new RecordNotFoundException('Record not found'));

        // Inject the mock into the locator
        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Assert exception is thrown
        $this->expectException(RecordNotFoundException::class);

        // Act
        $this->service->approveRegistration(99999);
    }

    public function testDeleteRegistrationSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get', 'delete']);

        $registration = new Entity(['id' => 1, 'user_id' => 5]);

        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('delete')
            ->with($registration)
            ->willReturn(true);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Act
        $result = $this->service->deleteRegistration(1);

        // Assert
        $this->assertTrue($result);
    }

    public function testDeleteRegistrationThrowsExceptionOnFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['get', 'delete']);

        $registration = new Entity(['id' => 1]);

        $registrationsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($registration);

        $registrationsTable->expects($this->once())
            ->method('delete')
            ->with($registration)
            ->willReturn(false);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to delete registration');

        // Act
        $this->service->deleteRegistration(1);
    }

    public function testMoveRegistrationsSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find', 'save']);

        /** @var \App\Model\Table\LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $tomorrow = new DateTime('tomorrow');
        $targetLeague = new Entity([
            'id' => 10,
            'start_date' => $tomorrow,
        ]);

        $registration1 = new Entity(['id' => 1, 'league_id' => 5]);
        $registration2 = new Entity(['id' => 2, 'league_id' => 5]);

        // Mock leagues table
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(10)
            ->willReturn($targetLeague);

        // Mock registrations find query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['id IN' => [1, 2]])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$registration1, $registration2]);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Mock save calls
        $registrationsTable->expects($this->exactly(2))
            ->method('save')
            ->willReturnCallback(function ($reg) {
                return $reg;
            });

        $this->getTableLocator()->set('Registrations', $registrationsTable);
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->moveRegistrations([1, 2], 10);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals(['id' => 1], $result[0]);
        $this->assertEquals(['id' => 2], $result[1]);
    }

    public function testMoveRegistrationsThrowsExceptionForPastLeague(): void
    {
        // Arrange
        /** @var \App\Model\Table\LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $yesterday = new DateTime('yesterday');
        $targetLeague = new Entity([
            'id' => 10,
            'start_date' => $yesterday,
        ]);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(10)
            ->willReturn($targetLeague);

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot move registrations to a league that has already started');

        // Act
        $this->service->moveRegistrations([1, 2], 10);
    }

    public function testMoveRegistrationsThrowsExceptionWhenNotAllFound(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var \App\Model\Table\LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $tomorrow = new DateTime('tomorrow');
        $targetLeague = new Entity([
            'id' => 10,
            'start_date' => $tomorrow,
        ]);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(10)
            ->willReturn($targetLeague);

        // Only return 1 registration when 3 were requested
        $registration1 = new Entity(['id' => 1, 'league_id' => 5]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['id IN' => [1, 2, 3]])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$registration1]); // Only 1 returned

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Registrations', $registrationsTable);
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('One or more registrations not found');

        // Act
        $this->service->moveRegistrations([1, 2, 3], 10);
    }

    public function testMoveRegistrationsThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find', 'save']);

        /** @var \App\Model\Table\LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $tomorrow = new DateTime('tomorrow');
        $targetLeague = new Entity([
            'id' => 10,
            'start_date' => $tomorrow,
        ]);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(10)
            ->willReturn($targetLeague);

        $registration1 = new Entity(['id' => 1, 'league_id' => 5]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['id IN' => [1]])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$registration1]);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Save fails
        $registrationsTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Registrations', $registrationsTable);
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to move registration 1');

        // Act
        $this->service->moveRegistrations([1], 10);
    }
}
