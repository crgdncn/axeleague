<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Controller\Api;

use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\LanesFixture;
use App\Test\Fixture\ScoringDevicesFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class ScoringDevicesControllerTest extends IntegrationTestCase
{
    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        UsersFixture::class,
        ArenasFixture::class,
        LanesFixture::class,
        ScoringDevicesFixture::class,
    ];

    public function setUp(): void
    {
        parent::setUp();

        // Configure request as JSON
        $this->configRequest([
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Charset' => 'UTF-8',
            ],
        ]);
    }

    public function testIndex(): void
    {
        // Arrange - login as a league runner
        $usersTable = $this->fetchTable('Users');
        $runner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($runner);

        // Create an arena and lane
        $arenasTable = $this->fetchTable('Arenas');
        $arena = $arenasTable->newEntity([
            'name' => 'Test Arena',
            'address' => '123 Test St',
            'city' => 'Durham',
            'province' => 'NC',
            'postal_code' => '27701',
            'phone' => '555-1234',
            'email' => 'test@arena.com',
            'capacity' => 20,
        ]);
        $arenasTable->save($arena);

        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->newEntity([
            'arena_id' => $arena->id,
            'lane_number' => 1,
            'is_active' => true,
        ]);
        $lanesTable->save($lane);

        // Create multiple active scoring devices
        $devicesTable = $this->fetchTable('ScoringDevices');
        for ($i = 1; $i <= 30; $i++) {
            $device = $devicesTable->newEntity([
                'lane_id' => $lane->id,
                'device_token' => "token_$i",
                'device_name' => "Device $i",
                'is_active' => true,
                'is_in_scoring_mode' => false,
            ]);
            $devicesTable->save($device);
        }

        // Act - GET request to index
        $this->get('/api/scoring-devices');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('links', $response);
        $this->assertArrayHasKey('devices', $response['data']);
        $this->assertGreaterThanOrEqual(25, count($response['data']['devices']));

        // Verify pagination metadata
        $this->assertArrayHasKey('pagination', $response['meta']);
        $this->assertArrayHasKey('count', $response['meta']['pagination']);
        $this->assertArrayHasKey('current_page', $response['meta']['pagination']);
        $this->assertArrayHasKey('per_page', $response['meta']['pagination']);
        $this->assertArrayHasKey('page_count', $response['meta']['pagination']);
        $this->assertArrayHasKey('has_next_page', $response['meta']['pagination']);
        $this->assertArrayHasKey('has_prev_page', $response['meta']['pagination']);

        // Verify pagination links
        $this->assertArrayHasKey('self', $response['links']);
        $this->assertArrayHasKey('first', $response['links']);
        $this->assertArrayHasKey('last', $response['links']);

        // Verify all devices are active
        foreach ($response['data']['devices'] as $device) {
            $this->assertTrue($device['is_active']);
        }
    }

    public function testIndexPaginationPage2(): void
    {
        // Arrange - login as a league runner
        $usersTable = $this->fetchTable('Users');
        $runner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($runner);

        // Create an arena and lane
        $arenasTable = $this->fetchTable('Arenas');
        $arena = $arenasTable->newEntity([
            'name' => 'Test Arena',
            'address' => '123 Test St',
            'city' => 'Durham',
            'province' => 'NC',
            'postal_code' => '27701',
            'phone' => '555-1234',
            'email' => 'test@arena.com',
            'capacity' => 20,
        ]);
        $arenasTable->save($arena);

        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->newEntity([
            'arena_id' => $arena->id,
            'lane_number' => 1,
            'is_active' => true,
        ]);
        $lanesTable->save($lane);

        // Create enough devices to have multiple pages
        $devicesTable = $this->fetchTable('ScoringDevices');
        for ($i = 1; $i <= 30; $i++) {
            $device = $devicesTable->newEntity([
                'lane_id' => $lane->id,
                'device_token' => "token_$i",
                'device_name' => "Device $i",
                'is_active' => true,
                'is_in_scoring_mode' => false,
            ]);
            $devicesTable->save($device);
        }

        // Act - GET request to page 2
        $this->get('/api/scoring-devices?page=2');

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();
        $this->assertEquals(2, $response['meta']['pagination']['current_page']);
        $this->assertTrue($response['meta']['pagination']['has_prev_page']);
        $this->assertNotNull($response['links']['prev']);
    }

    public function testIndexInvalidPage(): void
    {
        // Arrange - login as a league runner
        $usersTable = $this->fetchTable('Users');
        $runner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($runner);

        // Act - GET request to invalid page
        $this->get('/api/scoring-devices?page=999');

        // Assert
        $this->assertResponseCode(404);

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Invalid page requested', $response['error']['message']);
    }

    public function testIndexRequiresLeagueRunnerAuth(): void
    {
        // Arrange - login as a regular player
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Act - GET request to index
        $this->get('/api/scoring-devices');

        // Assert - should be forbidden
        $this->assertResponseCode(403);
    }

    public function testIndexRequiresAuth(): void
    {
        // Act - try without authentication
        $this->get('/api/scoring-devices');

        // Assert - should be unauthorized
        $this->assertResponseCode(401);
    }

    public function testIndexFiltersByActiveDevices(): void
    {
        // Arrange - login as admin to see all devices
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        // Create an arena and lane
        $arenasTable = $this->fetchTable('Arenas');
        $arena = $arenasTable->newEntity([
            'name' => 'Test Arena',
            'address' => '123 Test St',
            'city' => 'Durham',
            'province' => 'NC',
            'postal_code' => '27701',
            'phone' => '555-1234',
            'email' => 'test@arena.com',
            'capacity' => 20,
        ]);
        $arenasTable->save($arena);

        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->newEntity([
            'arena_id' => $arena->id,
            'lane_number' => 1,
            'is_active' => true,
        ]);
        $lanesTable->save($lane);

        // Create active and inactive devices
        $devicesTable = $this->fetchTable('ScoringDevices');

        // Create 5 active devices
        for ($i = 1; $i <= 5; $i++) {
            $device = $devicesTable->newEntity([
                'lane_id' => $lane->id,
                'device_token' => "active_token_$i",
                'device_name' => "Active Device $i",
                'is_active' => true,
                'is_in_scoring_mode' => false,
            ]);
            $devicesTable->save($device);
        }

        // Create 3 inactive devices
        for ($i = 1; $i <= 3; $i++) {
            $device = $devicesTable->newEntity([
                'lane_id' => $lane->id,
                'device_token' => "inactive_token_$i",
                'device_name' => "Inactive Device $i",
                'is_active' => false,
                'is_in_scoring_mode' => false,
            ]);
            $devicesTable->save($device);
        }

        // Act - GET request to index
        $this->get('/api/scoring-devices');

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('devices', $response['data']);

        // Verify only active devices are returned
        foreach ($response['data']['devices'] as $device) {
            $this->assertTrue($device['is_active'], 'Only active devices should be returned');
        }

        // Verify count matches active devices (5 from this test + any from fixtures)
        $activeCount = $devicesTable->find()->where(['is_active' => true])->count();
        $this->assertEquals($activeCount, $response['meta']['pagination']['count']);
    }
}
