<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\UsersController;
use App\Exception\ValidationException;
use App\Service\Entity\UserService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\UpdateProfileRequest;
use Cake\Http\ServerRequest;

class UsersControllerUnitTest extends UnitTestCase
{
    private UsersController $controller;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new ServerRequest([
            'url' => '/api/users/me',
            'environment' => ['REQUEST_METHOD' => 'PUT'],
        ]);

        $this->controller = new UsersController($this->request);
        $this->controller->setResponse(
            $this->controller->getResponse()
                ->withCharset('UTF-8'),
        );
    }

    protected function tearDown(): void
    {
        unset($this->controller, $this->request);
        parent::tearDown();
    }

    // ========== updateProfile() method tests ==========

    public function testUpdateProfileSuccess(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $requestData = ['name' => 'Updated Name'];
        $validatedData = ['name' => 'Updated Name'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody($requestData);

        $this->controller = new UsersController($this->request);

        $validator = $this->createMock(UpdateProfileRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $userService = $this->createMock(UserService::class);

        $expectedUser = [
            'id' => 1,
            'email' => 'user@example.com',
            'name' => 'Updated Name',
            'role' => 'player',
            'email_verified' => true,
            'must_change_password' => false,
        ];

        $userService->expects($this->once())
            ->method('updateProfile')
            ->with(1, 'Updated Name')
            ->willReturn($expectedUser);

        // Act
        $result = $this->controller->updateProfile($userService, $validator);

        // Assert
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertEquals('Updated Name', $body['data']['user']['name']);
        $this->assertEquals('user@example.com', $body['data']['user']['email']);
    }

    public function testUpdateProfileServiceException(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $requestData = ['name' => 'Updated Name'];
        $validatedData = ['name' => 'Updated Name'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody($requestData);

        $this->controller = new UsersController($this->request);

        $validator = $this->createMock(UpdateProfileRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willReturn($validatedData);

        $userService = $this->createMock(UserService::class);

        $userService->expects($this->once())
            ->method('updateProfile')
            ->with(1, 'Updated Name')
            ->willThrowException(new \RuntimeException('Failed to update profile'));

        // Act
        $result = $this->controller->updateProfile($userService, $validator);

        // Assert
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Failed to update profile', $body['error']['message']);
    }

    public function testUpdateProfileEmptyName(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $requestData = ['name' => ''];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody($requestData);

        $this->controller = new UsersController($this->request);

        $validator = $this->createMock(UpdateProfileRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($requestData)
            ->willThrowException(new ValidationException(['name' => ['Name cannot be empty']]));

        $userService = $this->createMock(UserService::class);
        $userService->expects($this->never())
            ->method('updateProfile');

        // Act
        $result = $this->controller->updateProfile($userService, $validator);

        // Assert
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
        $this->assertArrayHasKey('name', $body['error']['details']['errors']);
    }
}
