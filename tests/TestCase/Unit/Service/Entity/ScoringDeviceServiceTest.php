<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\ScoringDeviceService;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for ScoringDeviceService
 */
class ScoringDeviceServiceTest extends TestCase
{
    private ScoringDeviceService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new ScoringDeviceService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetDevicesReturnsOnlyActiveDevices(): void
    {
        // Arrange
        /** @var \App\Model\Table\ScoringDevicesTable&MockObject $devicesTable */
        $devicesTable = $this->getMockForModel('ScoringDevices', ['find']);

        $device1 = new Entity(['id' => 1, 'is_active' => true]);
        $device2 = new Entity(['id' => 2, 'is_active' => true]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Lanes.Arenas'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with(['ScoringDevices.is_active' => true])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$device1, $device2]);

        $devicesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('ScoringDevices', $devicesTable);

        // Act
        $result = $this->service->getDevices();

        // Assert
        $this->assertCount(2, $result);
        $this->assertTrue($result[0]->is_active);
        $this->assertTrue($result[1]->is_active);
    }

    public function testEnterScoringModeSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\ScoringDevicesTable&MockObject $devicesTable */
        $devicesTable = $this->getMockForModel('ScoringDevices', ['get', 'save']);

        $device = new Entity([
            'id' => 1,
            'is_in_scoring_mode' => false,
        ]);

        $userId = 1;

        // Configure mock to get device
        $devicesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($device);

        // Configure mock to verify scoring mode is enabled
        $devicesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) use ($userId) {
                return $savedEntity->is_in_scoring_mode === true
                    && $savedEntity->authenticated_by === $userId
                    && $savedEntity->authenticated_at !== null;
            }))
            ->willReturn($device);

        // Inject the mock into the locator
        $this->getTableLocator()->set('ScoringDevices', $devicesTable);

        // Act
        $result = $this->service->enterScoringMode(1, $userId);

        // Assert
        $this->assertTrue($result->is_in_scoring_mode);
    }

    public function testExitScoringModeWithValidPassword(): void
    {
        // Arrange
        /** @var \App\Model\Table\ScoringDevicesTable&MockObject $devicesTable */
        $devicesTable = $this->getMockForModel('ScoringDevices', ['get', 'save']);

        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get']);

        $device = new Entity([
            'id' => 1,
            'is_in_scoring_mode' => true,
        ]);

        $user = new Entity([
            'id' => 1,
            'password' => password_hash('password', PASSWORD_DEFAULT),
        ]);

        $userObject = (object) ['id' => 1];

        // Configure mocks
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $devicesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($device);

        $devicesTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->is_in_scoring_mode === false
                    && $savedEntity->last_used_at !== null;
            }))
            ->willReturn($device);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Users', $usersTable);
        $this->getTableLocator()->set('ScoringDevices', $devicesTable);

        // Act
        $result = $this->service->exitScoringMode(
            deviceId: 1,
            password: 'password',
            userId: $userObject->id,
        );

        // Assert
        $this->assertFalse($result->is_in_scoring_mode);
    }

    public function testExitScoringModeThrowsExceptionForInvalidPassword(): void
    {
        // Arrange
        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get']);

        $user = new Entity([
            'id' => 1,
            'password' => password_hash('password', PASSWORD_DEFAULT),
        ]);

        $userObject = (object) ['id' => 1];

        // Configure mock
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Users', $usersTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid password');

        // Act
        $this->service->exitScoringMode(
            deviceId: 1,
            password: 'wrong_password',
            userId: $userObject->id,
        );
    }

    public function testEnterScoringModeThrowsExceptionForInvalidDevice(): void
    {
        // Arrange
        /** @var \App\Model\Table\ScoringDevicesTable&MockObject $devicesTable */
        $devicesTable = $this->getMockForModel('ScoringDevices', ['get']);

        // Configure mock to throw exception
        $devicesTable->expects($this->once())
            ->method('get')
            ->with(99999)
            ->willThrowException(new RecordNotFoundException('Record not found'));

        // Inject the mock into the locator
        $this->getTableLocator()->set('ScoringDevices', $devicesTable);

        // Assert exception is thrown
        $this->expectException(RecordNotFoundException::class);

        // Act
        $this->service->enterScoringMode(99999, 1);
    }

    public function testEnterScoringModeThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\ScoringDevicesTable&MockObject $devicesTable */
        $devicesTable = $this->getMockForModel('ScoringDevices', ['get', 'save']);

        $device = new Entity(['id' => 1, 'is_in_scoring_mode' => false]);

        $devicesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($device);

        $devicesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('ScoringDevices', $devicesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to enter scoring mode');

        // Act
        $this->service->enterScoringMode(1, 1);
    }

    public function testExitScoringModeThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\ScoringDevicesTable&MockObject $devicesTable */
        $devicesTable = $this->getMockForModel('ScoringDevices', ['get', 'save']);

        /** @var \App\Model\Table\UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get']);

        $device = new Entity(['id' => 1, 'is_in_scoring_mode' => true]);
        $user = new Entity(['id' => 1, 'password' => password_hash('password', PASSWORD_DEFAULT)]);
        $userObject = (object) ['id' => 1];

        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $devicesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($device);

        $devicesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Users', $usersTable);
        $this->getTableLocator()->set('ScoringDevices', $devicesTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to exit scoring mode');

        // Act
        $this->service->exitScoringMode(
            deviceId: 1,
            password: 'password',
            userId: $userObject->id,
        );
    }
}
