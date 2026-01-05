<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\RegistrationsController;
use App\Exception\ValidationException;
use App\Service\Entity\QuickRegisterService;
use App\Service\Entity\RegistrationService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\CreateRegistrationRequest;
use App\Validator\Request\MoveRegistrationsRequest;
use App\Validator\Request\QuickRegisterRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class RegistrationsControllerUnitTest extends UnitTestCase
{
    private RegistrationsController $controller;
    private RegistrationService|MockObject $registrationService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registrationService = $this->createMock(RegistrationService::class);

        $this->request = new ServerRequest([
            'url' => '/api/registrations',
            'environment' => ['REQUEST_METHOD' => 'GET'],
        ]);

        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testIndex(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'player'];
        $expectedRegistrations = [
            (object) ['id' => 1, 'user_id' => 1, 'league_id' => 1],
            (object) ['id' => 2, 'user_id' => 1, 'league_id' => 2],
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('getRegistrations')
            ->with($user)
            ->willReturn($expectedRegistrations);

        // Act
        $result = $this->controller->index($this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('registrations', $body['data']);
        $this->assertCount(2, $body['data']['registrations']);
    }

    public function testIndexAsAdmin(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedRegistrations = [
            (object) ['id' => 1, 'user_id' => 2],
            (object) ['id' => 2, 'user_id' => 3],
            (object) ['id' => 3, 'user_id' => 4],
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('getRegistrations')
            ->with($user)
            ->willReturn($expectedRegistrations);

        // Act
        $result = $this->controller->index($this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('registrations', $body['data']);
        $this->assertCount(3, $body['data']['registrations']);
    }

    public function testAdd(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'role' => 'player'];
        $registrationData = [
            'league_id' => 5,
            'amount' => 50.00,
        ];
        $expectedRegistration = (object) [
            'id' => 10,
            'user_id' => 2,
            'league_id' => 5,
            'amount' => 50.00,
            'status' => 'pending',
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($registrationData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateRegistrationRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($registrationData);

        $this->registrationService
            ->expects($this->once())
            ->method('createRegistration')
            ->with(2, 5, 50.00, 'pending')
            ->willReturn($expectedRegistration);

        // Act
        $result = $this->controller->add($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('registration', $body['data']);
        $this->assertEquals(5, $body['data']['registration']['league_id']);
        $this->assertEquals('pending', $body['data']['registration']['status']);
    }

    public function testAddWithValidationError(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'role' => 'player'];
        $registrationData = ['league_id' => 'invalid'];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($registrationData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateRegistrationRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'league_id' => ['League ID must be a valid integer'],
            ]));

        $this->registrationService
            ->expects($this->never())
            ->method('createRegistration');

        // Act
        $result = $this->controller->add($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('VALIDATION_ERROR', $body['error']['code']);
    }

    public function testAddWithDuplicateRegistration(): void
    {
        // Arrange
        $user = (object) ['id' => 2, 'role' => 'player'];
        $registrationData = [
            'league_id' => 5,
            'amount' => 50.00,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($registrationData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(CreateRegistrationRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($registrationData);

        $this->registrationService
            ->expects($this->once())
            ->method('createRegistration')
            ->with(2, 5, 50.00, 'pending')
            ->willThrowException(new \RuntimeException('Already registered for this league'));

        // Act
        $result = $this->controller->add($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Already registered for this league', $body['error']['message']);
    }

    public function testApprove(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedRegistration = (object) [
            'id' => 7,
            'status' => 'approved',
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('approveRegistration')
            ->with(7)
            ->willReturn($expectedRegistration);

        // Act
        $result = $this->controller->approve(7, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('registration', $body['data']);
        $this->assertEquals('approved', $body['data']['registration']['status']);
    }

    public function testApproveWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('approveRegistration')
            ->with(999)
            ->willThrowException(new \RuntimeException('Registration not found'));

        // Act
        $result = $this->controller->approve(999, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Registration not found', $body['error']['message']);
    }

    public function testReject(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $expectedRegistration = (object) [
            'id' => 8,
            'status' => 'rejected',
        ];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('rejectRegistration')
            ->with(8)
            ->willReturn($expectedRegistration);

        // Act
        $result = $this->controller->reject(8, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('registration', $body['data']);
        $this->assertEquals('rejected', $body['data']['registration']['status']);
    }

    public function testRejectWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('rejectRegistration')
            ->with(999)
            ->willThrowException(new \RuntimeException('Registration not found'));

        // Act
        $result = $this->controller->reject(999, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Registration not found', $body['error']['message']);
    }

    public function testRejectAlreadyApprovedRegistration(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('rejectRegistration')
            ->with(5)
            ->willThrowException(new \RuntimeException('Cannot reject approved registration'));

        // Act
        $result = $this->controller->reject(5, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Cannot reject approved registration', $body['error']['message']);
    }

    public function testDelete(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('deleteRegistration')
            ->with(10)
            ->willReturn(true);

        // Act
        $result = $this->controller->delete(10, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertTrue($body['data']['success']);
    }

    public function testDeleteWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];

        $this->request = $this->request->withAttribute('identity', $user);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->registrationService
            ->expects($this->once())
            ->method('deleteRegistration')
            ->with(999)
            ->willThrowException(new \RuntimeException('Registration not found'));

        // Act
        $result = $this->controller->delete(999, $this->registrationService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Registration not found', $body['error']['message']);
    }

    public function testMove(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $moveData = [
            'registration_ids' => [1, 2, 3],
            'target_league_id' => 5,
        ];
        $expectedResult = [
            ['id' => 1],
            ['id' => 2],
            ['id' => 3],
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($moveData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(MoveRegistrationsRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($moveData);

        $this->registrationService
            ->expects($this->once())
            ->method('moveRegistrations')
            ->with([1, 2, 3], 5)
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->move($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('registrations', $body['data']);
        $this->assertCount(3, $body['data']['registrations']);
    }

    public function testMoveWithMissingRegistrationIds(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $moveData = [
            'target_league_id' => 5,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($moveData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(MoveRegistrationsRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'registration_ids' => ['Registration IDs are required'],
            ]));

        // Act
        $result = $this->controller->move($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function testMoveWithMissingTargetLeagueId(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $moveData = [
            'registration_ids' => [1, 2, 3],
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($moveData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(MoveRegistrationsRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'target_league_id' => ['Target league ID is required'],
            ]));

        // Act
        $result = $this->controller->move($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function testMoveWithException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $moveData = [
            'registration_ids' => [1, 2, 3],
            'target_league_id' => 5,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($moveData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(MoveRegistrationsRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($moveData);

        $this->registrationService
            ->expects($this->once())
            ->method('moveRegistrations')
            ->with([1, 2, 3], 5)
            ->willThrowException(new \RuntimeException('Cannot move registrations to a league that has already started'));

        // Act
        $result = $this->controller->move($this->registrationService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Cannot move registrations to a league that has already started', $body['error']['message']);
    }

    public function testQuickRegisterWithNewUser(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $quickRegisterData = [
            'email' => 'newuser@example.com',
            'name' => 'New User',
            'league_id' => 5,
            'auto_approve' => false,
        ];

        // Validator transform() returns properly typed data
        $validatedData = [
            'email' => 'newuser@example.com',
            'name' => 'New User',
            'league_id' => 5,
            'auto_approve' => false,
        ];

        $expectedResult = [
            'registration' => (object) ['id' => 1, 'user_id' => 99],
            'is_new_user' => true,
            'temporary_password' => 'WalkIn2024!',
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($quickRegisterData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(QuickRegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($validatedData);

        $quickRegisterService = $this->createMock(QuickRegisterService::class);
        $quickRegisterService->expects($this->once())
            ->method('quickRegister')
            ->with('newuser@example.com', 'New User', 5, false)
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->quickRegister($quickRegisterService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertTrue($body['data']['is_new_user']);
        $this->assertEquals('WalkIn2024!', $body['data']['temporary_password']);
    }

    public function testQuickRegisterWithExistingUser(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $quickRegisterData = [
            'email' => 'existing@example.com',
            'name' => 'Existing User',
            'league_id' => 5,
            'auto_approve' => true,
        ];

        // Validator transform() returns properly typed data
        $validatedData = [
            'email' => 'existing@example.com',
            'name' => 'Existing User',
            'league_id' => 5,
            'auto_approve' => true,
        ];

        $expectedResult = [
            'registration' => (object) ['id' => 2, 'user_id' => 50],
            'is_new_user' => false,
            'temporary_password' => 'WalkIn2024!',
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($quickRegisterData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(QuickRegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($validatedData);

        $quickRegisterService = $this->createMock(QuickRegisterService::class);
        $quickRegisterService->expects($this->once())
            ->method('quickRegister')
            ->with('existing@example.com', 'Existing User', 5, true)
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->quickRegister($quickRegisterService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertFalse($body['data']['is_new_user']);
    }

    public function testQuickRegisterWithServiceException(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $quickRegisterData = [
            'email' => 'test@example.com',
            'name' => 'Test User',
            'league_id' => 999,
        ];

        // Validator transform() returns properly typed data
        $validatedData = [
            'email' => 'test@example.com',
            'name' => 'Test User',
            'league_id' => 999,
            'auto_approve' => false,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($quickRegisterData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(QuickRegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($validatedData);

        $quickRegisterService = $this->createMock(QuickRegisterService::class);
        $quickRegisterService->expects($this->once())
            ->method('quickRegister')
            ->willThrowException(new \RuntimeException('League not found'));

        // Act
        $result = $this->controller->quickRegister($quickRegisterService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('League not found', $body['error']['message']);
    }

    public function testQuickRegisterWithMissingEmail(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $quickRegisterData = [
            'name' => 'John Doe',
            'league_id' => 5,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($quickRegisterData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(QuickRegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'email' => ['Email is required'],
            ]));

        $quickRegisterService = $this->createMock(QuickRegisterService::class);

        // Act
        $result = $this->controller->quickRegister($quickRegisterService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function testQuickRegisterWithMissingName(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $quickRegisterData = [
            'email' => 'john@example.com',
            'league_id' => 5,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($quickRegisterData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(QuickRegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'name' => ['Name is required'],
            ]));

        $quickRegisterService = $this->createMock(QuickRegisterService::class);

        // Act
        $result = $this->controller->quickRegister($quickRegisterService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function testQuickRegisterWithMissingLeagueId(): void
    {
        // Arrange
        $user = (object) ['id' => 1, 'role' => 'admin'];
        $quickRegisterData = [
            'email' => 'john@example.com',
            'name' => 'John Doe',
        ];

        $this->request = $this->request
            ->withAttribute('identity', $user)
            ->withParsedBody($quickRegisterData);
        $this->controller = new RegistrationsController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(QuickRegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'league_id' => ['League ID is required'],
            ]));

        $quickRegisterService = $this->createMock(QuickRegisterService::class);

        // Act
        $result = $this->controller->quickRegister($quickRegisterService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }
}
