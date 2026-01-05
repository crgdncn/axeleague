<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Controller\Api;

use App\Model\Enum\UserRole;
use App\Service\Entity\EmailVerificationService;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;
use Mockery\MockInterface;

class AuthControllerTest extends IntegrationTestCase
{
    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        UsersFixture::class,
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

    public function testLoginSuccess(): void
    {
        // Act - Make HTTP POST request with fixture user credentials
        $this->post('/api/auth/login', json_encode([
            'email' => 'player@example.com',
            'password' => 'password',
        ]));

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('token', $response['data']);
        $this->assertArrayHasKey('user', $response['data']);
        $this->assertEquals('player@example.com', $response['data']['user']['email']);
        $this->assertEquals('Test Player', $response['data']['user']['name']);
    }

    public function testLoginMissingCredentials(): void
    {
        // Act - Make HTTP POST request with missing password
        $this->post('/api/auth/login', json_encode([
            'email' => 'test@example.com',
        ]));

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Password is required', $response['error']['message']);

        $this->post('/api/auth/login', json_encode([
            'password' => 'letmein',
        ]));

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Email is required', $response['error']['message']);
    }

    public function testLoginInvalidEmail(): void
    {
        // Act - Make HTTP POST request with non-existent email
        $this->post('/api/auth/login', json_encode([
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]));

        // Assert
        $this->assertResponseCode(401);
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Invalid credentials', $response['error']['message']);
    }

    public function testLoginInvalidPassword(): void
    {
        // Act - Make HTTP POST request with wrong password
        $this->post('/api/auth/login', json_encode([
            'email' => 'player@example.com',
            'password' => 'wrongpassword',
        ]));

        // Assert
        $this->assertResponseCode(401);
        $response = $this->getJsonResponse();
        $this->assertEquals('Invalid credentials', $response['error']['message']);
    }

    public function testRegisterSuccess(): void
    {
        $this->mockService(EmailVerificationService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendVerificationEmail')
                ->withAnyArgs()
                ->andReturn(true);
        });

        // Act - Make HTTP POST request to register
        $this->post('/api/auth/register', json_encode([
            'email' => ($email = $this->faker->email()),
            'password' => uniqid('pwd_', true),
            'name' => ($name = $this->faker->name()),
            'role' => UserRole::PLAYER->value,
        ], JSON_THROW_ON_ERROR));

        // Assert
        $this->assertResponseCode(201);
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('token', $response['data']);
        $this->assertArrayHasKey('user', $response['data']);
        $this->assertEquals($email, $response['data']['user']['email']);

        // Verify user was created in database
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->find()->where(['email' => $email])->first();
        $this->assertNotNull($user);
        $this->assertEquals($name, $user->name);
    }

    public function testMe(): void
    {
        // Arrange - Login to get token with fixture user
        $this->post('/api/auth/login', json_encode([
            'email' => 'player@example.com',
            'password' => 'password',
        ]));
        $loginResponse = $this->getJsonResponse();
        $token = $loginResponse['data']['token'];

        // Act - Make authenticated GET request with JWT token
        $this->configRequest([
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ],
        ]);
        $this->get('/api/auth/me');

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('user', $response['data']);
        $this->assertEquals('player@example.com', $response['data']['user']['email']);
        $this->assertEquals('Test Player', $response['data']['user']['name']);
    }
}
