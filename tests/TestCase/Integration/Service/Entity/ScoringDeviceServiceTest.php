<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\ScoringDeviceService;
use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\LanesFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\ScoringDevicesFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class ScoringDeviceServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        ArenasFixture::class,
        LanesFixture::class,
        ScoringDevicesFixture::class,
    ];

    protected ScoringDeviceService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new ScoringDeviceService();
        $this->service->setTableLocator($this->getTableLocator());
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetDevicesReturnsOnlyActiveDevices(): void
    {
        // Arrange
        $lane = $this->getLane();
        $this->createScoringDevice($lane->id, 'Device 1', true);
        $this->createScoringDevice($lane->id, 'Device 2', true);
        $this->createScoringDevice($lane->id, 'Inactive Device', false);

        // Act
        $devices = $this->service->getDevices();

        // Assert
        $this->assertIsArray($devices);
        $this->assertCount(2, $devices);
        foreach ($devices as $device) {
            $this->assertTrue($device->is_active);
        }
    }

    public function testGetDevicesReturnsEmptyArrayWhenNoActiveDevices(): void
    {
        // Arrange
        $lane = $this->getLane();
        $this->createScoringDevice($lane->id, 'Inactive Device', false);

        // Act
        $devices = $this->service->getDevices();

        // Assert
        $this->assertIsArray($devices);
        $this->assertCount(0, $devices);
    }

    public function testGetDevicesContainsArenas(): void
    {
        // Arrange
        $lane = $this->getLane();
        $this->createScoringDevice($lane->id, 'Device 1', true);

        // Act
        $devices = $this->service->getDevices();

        // Assert
        $this->assertCount(1, $devices);
        $this->assertNotNull($devices[0]->lane);
        $this->assertNotNull($devices[0]->lane->arena);
        $this->assertEquals($lane->arena_id, $devices[0]->lane->arena->id);
    }

    public function testEnterScoringModeSuccessfully(): void
    {
        // Arrange
        $lane = $this->getLane();
        $device = $this->createScoringDevice($lane->id, 'Test Device', true);
        $users = $this->getUsers(1);

        // Act
        $result = $this->service->enterScoringMode($device->id, $users[0]->id);

        // Assert
        $this->assertEquals($device->id, $result->id);
        $this->assertTrue($result->is_in_scoring_mode);
        $this->assertEquals($users[0]->id, $result->authenticated_by);
        $this->assertNotNull($result->authenticated_at);
    }

    public function testEnterScoringModeThrowsExceptionForInvalidId(): void
    {
        // Arrange
        $users = $this->getUsers(1);

        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->enterScoringMode(99999, $users[0]->id);
    }

    public function testExitScoringModeSuccessfully(): void
    {
        // Arrange
        $lane = $this->getLane();
        $device = $this->createScoringDevice($lane->id, 'Test Device', true);
        $users = $this->getUsers(1);

        // Enter scoring mode first
        $this->service->enterScoringMode($device->id, $users[0]->id);

        // Act
        $result = $this->service->exitScoringMode(
            deviceId: $device->id,
            password: 'password',
            userId: $users[0]->id,
        );

        // Assert
        $this->assertEquals($device->id, $result->id);
        $this->assertFalse($result->is_in_scoring_mode);
        $this->assertNotNull($result->last_used_at);
    }

    public function testExitScoringModeThrowsExceptionForInvalidPassword(): void
    {
        // Arrange
        $lane = $this->getLane();
        $device = $this->createScoringDevice($lane->id, 'Test Device', true);
        $users = $this->getUsers(1);

        $this->service->enterScoringMode($device->id, $users[0]->id);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid password');

        // Act
        $this->service->exitScoringMode(
            deviceId: $device->id,
            password: 'wrong_password',
            userId: $users[0]->id,
        );
    }

    public function testExitScoringModeThrowsExceptionForInvalidId(): void
    {
        // Arrange
        $users = $this->getUsers(1);

        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->exitScoringMode(
            deviceId: 99999,
            password: 'password',
            userId: $users[0]->id,
        );
    }

    private function getLane(): object
    {
        $lanesTable = $this->getTableLocator()->get('Lanes');

        return $lanesTable->find()->contain(['Arenas'])->first();
    }

    private function createScoringDevice(int $laneId, string $name, bool $isActive): object
    {
        $devicesTable = $this->getTableLocator()->get('ScoringDevices');

        $device = $devicesTable->newEntity([
            'lane_id' => $laneId,
            'device_name' => $name,
            'device_token' => $this->faker->uuid(),
            'is_active' => $isActive,
            'is_in_scoring_mode' => false,
        ]);

        $devicesTable->save($device);

        return $device;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
