<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Controller\Api;

use App\Test\Fixture\BlackoutDatesFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class BlackoutDatesControllerTest extends IntegrationTestCase
{
    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        UsersFixture::class,
        BlackoutDatesFixture::class,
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
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->find()->first();
        $this->loginAsUser($user);

        // Act
        $this->get('/api/blackout-dates');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('blackout_dates', $response['data']);
        $this->assertIsArray($response['data']['blackout_dates']);
        $this->assertGreaterThan(0, count($response['data']['blackout_dates']));
    }

    public function testView(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->find()->first();
        $this->loginAsUser($user);

        // Act
        $this->get('/api/blackout-dates/1');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('blackout_date', $response['data']);
        $this->assertEquals(1, $response['data']['blackout_date']['id']);
        $this->assertArrayHasKey('name', $response['data']['blackout_date']);
    }

    public function testViewWithInvalidId(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->find()->first();
        $this->loginAsUser($user);

        // Act
        $this->get('/api/blackout-dates/99999');

        // Assert
        $this->assertResponseError();
    }

    public function testAdd(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        $data = [
            'name' => 'Test Tournament',
            'description' => 'Annual tournament',
            'start_date' => '2025-08-15',
            'end_date' => '2025-08-17',
            'is_active' => true,
        ];

        // Act
        $this->post('/api/blackout-dates', json_encode($data));

        // Assert
        $this->assertResponseCode(201);
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('blackout_date', $response['data']);
        $this->assertEquals('Test Tournament', $response['data']['blackout_date']['name']);
        $this->assertEquals('Annual tournament', $response['data']['blackout_date']['description']);
    }

    public function testAddRequiresAuth(): void
    {
        // Arrange
        $data = [
            'name' => 'Test Blackout',
            'start_date' => '2025-08-15',
            'end_date' => '2025-08-17',
        ];

        // Act
        $this->post('/api/blackout-dates', json_encode($data));

        // Assert
        $this->assertResponseCode(401);
    }

    public function testAddWithInvalidData(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        $data = [
            'name' => '', // Invalid - empty name
            'start_date' => '2025-08-15',
            'end_date' => '2025-08-17',
        ];

        // Act
        $this->post('/api/blackout-dates', json_encode($data));

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
    }

    public function testEdit(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        $data = [
            'name' => 'Updated Name',
            'description' => 'Updated description',
        ];

        // Act
        $this->put('/api/blackout-dates/1', json_encode($data));

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('blackout_date', $response['data']);
        $this->assertEquals('Updated Name', $response['data']['blackout_date']['name']);
        $this->assertEquals('Updated description', $response['data']['blackout_date']['description']);
    }

    public function testEditRequiresAuth(): void
    {
        // Arrange
        $data = ['name' => 'Updated Name'];

        // Act
        $this->put('/api/blackout-dates/1', json_encode($data));

        // Assert
        $this->assertResponseCode(401);
    }

    public function testEditWithInvalidId(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        $data = ['name' => 'Updated Name'];

        // Act
        $this->put('/api/blackout-dates/99999', json_encode($data));

        // Assert
        $this->assertResponseCode(404);
    }

    public function testDelete(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        // Act
        $this->delete('/api/blackout-dates/1');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('success', $response['data']);
        $this->assertTrue($response['data']['success']);

        // Verify it's deleted
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');
        $this->assertFalse($blackoutDatesTable->exists(['id' => 1]));
    }

    public function testDeleteRequiresAuth(): void
    {
        // Act
        $this->delete('/api/blackout-dates/1');

        // Assert
        $this->assertResponseCode(401);
    }

    public function testDeleteWithInvalidId(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        // Act
        $this->delete('/api/blackout-dates/99999');

        // Assert
        $this->assertResponseCode(400);
    }
}
