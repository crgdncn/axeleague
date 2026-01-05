<?php

namespace App\Test\TestCase\Integration;

use App\Model\Entity\User;
use App\Service\JwtAuthTokenService;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase as CakeTestCase;
use Faker\Factory as FakerFactory;
use Faker\Generator;

class IntegrationTestCase extends CakeTestCase
{
    use IntegrationTestTrait;

    protected Generator $faker;

    public function setUp(): void
    {
        parent::setUp();
        $this->faker = FakerFactory::create();
    }

    public function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * Helper method to get JSON response from the last request
     *
     * @return array
     * @throws \JsonException
     */
    protected function getJsonResponse(): array
    {
        $this->_response->getBody()->rewind();
        $body = $this->_response->getBody()->getContents();
        $this->_response->getBody()->rewind();

        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Helper method to authenticate as a user in integration tests
     *
     * @param \stdClass|User $user The user to authenticate as
     * @return void
     */
    protected function loginAsUser(\stdClass|User $user): void
    {
        // Convert stdClass to User entity if needed
        if ($user instanceof \stdClass) {
            $userEntity = new User([
                'id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
            ]);
        } else {
            $userEntity = $user;
        }

        $tokenService = new JwtAuthTokenService();
        $token = $tokenService->generateToken($userEntity);

        $this->configRequest([
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
            ],
        ]);
    }
}
