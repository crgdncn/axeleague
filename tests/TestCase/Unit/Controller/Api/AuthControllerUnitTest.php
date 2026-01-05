<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Controller\Api;

use App\Controller\Api\AuthController;
use App\Exception\ValidationException;
use App\Job\SendPasswordChangedEmailJob;
use App\Model\Entity\User;
use App\Service\ApiAuthService;
use App\Service\Entity\EmailVerificationService;
use App\Service\Entity\UserService;
use App\Service\QueueService;
use App\Test\TestCase\Unit\UnitTestCase;
use App\Validator\Request\ChangePasswordRequest;
use App\Validator\Request\LoginRequest;
use App\Validator\Request\RegisterRequest;
use App\Validator\Request\UpdateEmailRequest;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\MockObject\MockObject;

class AuthControllerUnitTest extends UnitTestCase
{
    private AuthController $controller;
    private ApiAuthService|MockObject $apiAuthService;
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->apiAuthService = $this->createMock(ApiAuthService::class);

        $this->request = new ServerRequest([
            'url' => '/api/auth',
            'environment' => ['REQUEST_METHOD' => 'POST'],
        ]);

        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));
    }

    public function testLoginSuccess(): void
    {
        // Arrange
        $expectedResult = [
            'token' => 'mock-jwt-token',
            'user' => [
                'id' => 1,
                'email' => 'admin@example.com',
                'name' => 'Admin User',
                'role' => 'admin',
            ],
        ];

        $this->request = $this->request->withParsedBody([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(LoginRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'email' => 'admin@example.com',
                'password' => 'password',
            ]);

        $this->apiAuthService
            ->expects($this->once())
            ->method('authenticate')
            ->with('admin@example.com', 'password')
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->login($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('token', $body['data']);
        $this->assertArrayHasKey('user', $body['data']);
        $this->assertEquals('admin@example.com', $body['data']['user']['email']);
        $this->assertEquals('Admin User', $body['data']['user']['name']);
    }

    public function testLoginMissingCredentials(): void
    {
        // Arrange
        $this->request = $this->request->withParsedBody([
            'email' => 'test@example.com',
        ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(LoginRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'password' => ['Password is required'],
            ]));

        $this->apiAuthService
            ->expects($this->never())
            ->method('authenticate');

        // Act
        $result = $this->controller->login($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function testLoginInvalidEmail(): void
    {
        // Arrange
        $this->request = $this->request->withParsedBody([
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(LoginRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'email' => 'nonexistent@example.com',
                'password' => 'password123',
            ]);

        $this->apiAuthService
            ->expects($this->once())
            ->method('authenticate')
            ->with('nonexistent@example.com', 'password123')
            ->willThrowException(new \RuntimeException('Invalid credentials'));

        // Act
        $result = $this->controller->login($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(401, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertEquals('Invalid credentials', $body['error']['message']);
    }

    public function testLoginInvalidPassword(): void
    {
        // Arrange
        $this->request = $this->request->withParsedBody([
            'email' => 'admin@example.com',
            'password' => 'wrongpassword',
        ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(LoginRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'email' => 'admin@example.com',
                'password' => 'wrongpassword',
            ]);

        $this->apiAuthService
            ->expects($this->once())
            ->method('authenticate')
            ->with('admin@example.com', 'wrongpassword')
            ->willThrowException(new \RuntimeException('Invalid credentials'));

        // Act
        $result = $this->controller->login($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(401, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Invalid credentials', $body['error']['message']);
    }

    public function testRegisterSuccess(): void
    {
        // Arrange
        $requestData = [
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'name' => 'New User',
            'role' => 'player',
        ];

        $expectedResult = [
            'token' => 'mock-jwt-token',
            'user' => [
                'id' => 5,
                'email' => 'newuser@example.com',
                'name' => 'New User',
                'role' => 'player',
            ],
        ];

        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(RegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($requestData);

        $this->apiAuthService
            ->expects($this->once())
            ->method('registerUser')
            ->with(...$requestData)
            ->willReturn($expectedResult);

        // Act
        $result = $this->controller->register($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(201, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('token', $body['data']);
        $this->assertArrayHasKey('user', $body['data']);
        $this->assertEquals('newuser@example.com', $body['data']['user']['email']);
    }

    public function testRegisterFailure(): void
    {
        // Arrange - missing required field
        $requestData = [
            'email' => '',
            'password' => 'password123',
        ];

        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(RegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'email' => ['Email is required'],
            ]));

        $this->apiAuthService
            ->expects($this->never())
            ->method('registerUser');

        // Act
        $result = $this->controller->register($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('meta', $body);
    }

    public function testRegisterWithRuntimeException(): void
    {
        // Arrange
        $requestData = [
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'name' => 'New User',
            'role' => 'player',
        ];

        $this->request = $this->request->withParsedBody($requestData);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(RegisterRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn($requestData);

        $this->apiAuthService
            ->expects($this->once())
            ->method('registerUser')
            ->with(...$requestData)
            ->willThrowException(new \RuntimeException('Email already exists'));

        // Act
        $result = $this->controller->register($this->apiAuthService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Email already exists', $body['error']['message']);
    }

    public function testMe(): void
    {
        // Arrange
        $currentUser = (object) [
            'id' => 1,
            'email' => 'current@example.com',
            'role' => 'player',
        ];

        $expectedUserData = [
            'id' => 1,
            'email' => 'current@example.com',
            'name' => 'Current User',
            'role' => 'player',
        ];

        $this->request = $this->request->withAttribute('identity', $currentUser);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $this->apiAuthService
            ->expects($this->once())
            ->method('userData')
            ->with($currentUser)
            ->willReturn($expectedUserData);

        // Act
        $result = $this->controller->me($this->apiAuthService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('user', $body['data']);
        $this->assertEquals('current@example.com', $body['data']['user']['email']);
        $this->assertEquals('Current User', $body['data']['user']['name']);
    }

    public function testVerifyEmailSuccess(): void
    {
        // Arrange
        $token = 'valid-token-123';
        $this->request = $this->request->withQueryParams(['token' => $token]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('verifyEmail')
            ->with($token)
            ->willReturn([
                'success' => true,
                'message' => 'Email verified successfully',
            ]);

        // Act
        $result = $this->controller->verifyEmail($emailService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertTrue($body['data']['success']);
        $this->assertEquals('Email verified successfully', $body['data']['message']);
    }

    public function testVerifyEmailMissingToken(): void
    {
        // Arrange - no token in query params
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->never())
            ->method('verifyEmail');

        // Act
        $result = $this->controller->verifyEmail($emailService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertEquals('Verification token is required', $body['error']['message']);
    }

    public function testVerifyEmailFailureWithoutEmail(): void
    {
        // Arrange
        $token = 'invalid-token';
        $this->request = $this->request->withQueryParams(['token' => $token]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('verifyEmail')
            ->with($token)
            ->willReturn([
                'success' => false,
                'message' => 'Invalid verification token',
            ]);

        // Act
        $result = $this->controller->verifyEmail($emailService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertFalse($body['data']['success']);
        $this->assertEquals('Invalid verification token', $body['data']['message']);
        $this->assertNull($body['data']['email']);
    }

    public function testVerifyEmailFailureWithExpiredToken(): void
    {
        // Arrange
        $token = 'expired-token';
        $this->request = $this->request->withQueryParams(['token' => $token]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('verifyEmail')
            ->with($token)
            ->willReturn([
                'success' => false,
                'message' => 'Verification token has expired',
                'email' => 'user@example.com',
            ]);

        // Act
        $result = $this->controller->verifyEmail($emailService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(410, $result->getStatusCode()); // 410 Gone
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertFalse($body['data']['success']);
        $this->assertEquals('Verification token has expired', $body['data']['message']);
        $this->assertEquals('user@example.com', $body['data']['email']);
    }

    public function testResendVerificationSuccess(): void
    {
        // Arrange
        $email = 'user@example.com';
        $this->request = $this->request->withParsedBody(['email' => $email]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\ResendVerificationRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['email' => $email])
            ->willReturn(['email' => $email]);

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('resendVerificationEmail')
            ->with($email);

        // Act
        $result = $this->controller->resendVerification($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertTrue($body['data']['success']);
        $this->assertStringContainsString('If an account exists', $body['data']['message']);
    }

    public function testResendVerificationWithValidationError(): void
    {
        // Arrange
        $this->request = $this->request->withParsedBody(['email' => 'invalid']);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\ResendVerificationRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['email' => 'invalid'])
            ->willThrowException(new ValidationException(['email' => ['Invalid email format']]));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->never())
            ->method('resendVerificationEmail');

        // Act
        $result = $this->controller->resendVerification($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
        $this->assertArrayHasKey('details', $body['error']);
        $this->assertArrayHasKey('errors', $body['error']['details']);
    }

    public function testResendVerificationSuppressesEmailServiceException(): void
    {
        // Arrange
        $email = 'nonexistent@example.com';
        $this->request = $this->request->withParsedBody(['email' => $email]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(\App\Validator\Request\ResendVerificationRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with(['email' => $email])
            ->willReturn(['email' => $email]);

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('resendVerificationEmail')
            ->with($email)
            ->willThrowException(new \Exception('User not found'));

        // Act - should still return success to prevent email enumeration
        $result = $this->controller->resendVerification($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertTrue($body['data']['success']);
        $this->assertStringContainsString('If an account exists', $body['data']['message']);
    }

    public function testUpdateEmailSuccess(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'current@example.com', 'role' => 'player'];
        $newEmail = 'newemail@example.com';

        $user = new User(['id' => 1, 'email' => 'current@example.com']);

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody(['email' => $newEmail]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateEmailRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn(['email' => $newEmail]);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('initiateEmailChange')
            ->with($user, $newEmail)
            ->willReturn(['success' => true]);

        // Act
        $result = $this->controller->updateEmail($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertTrue($body['data']['success']);
        $this->assertStringContainsString('Verification email sent', $body['data']['message']);
    }

    public function testUpdateEmailMissingEmail(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'current@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody(['email' => '']);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateEmailRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'email' => ['Email is required'],
            ]));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->never())
            ->method('initiateEmailChange');

        // Act
        $result = $this->controller->updateEmail($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
    }

    public function testUpdateEmailInvalidFormat(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'current@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody(['email' => 'invalid-email-format']);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateEmailRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'email' => ['Invalid email format'],
            ]));

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->never())
            ->method('initiateEmailChange');

        // Act
        $result = $this->controller->updateEmail($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
    }

    public function testUpdateEmailServiceFailure(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'current@example.com', 'role' => 'player'];
        $newEmail = 'existing@example.com';

        $user = new User(['id' => 1, 'email' => 'current@example.com']);

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody(['email' => $newEmail]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateEmailRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn(['email' => $newEmail]);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('initiateEmailChange')
            ->with($user, $newEmail)
            ->willReturn(['success' => false, 'message' => 'Email already in use']);

        // Act
        $result = $this->controller->updateEmail($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Email already in use', $body['error']['message']);
    }

    public function testUpdateEmailWithRuntimeException(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'current@example.com', 'role' => 'player'];
        $newEmail = 'newemail@example.com';

        $user = new User(['id' => 1, 'email' => 'current@example.com']);

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody(['email' => $newEmail]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateEmailRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn(['email' => $newEmail]);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        $emailService = $this->createMock(EmailVerificationService::class);
        $emailService->expects($this->once())
            ->method('initiateEmailChange')
            ->with($user, $newEmail)
            ->willThrowException(new \RuntimeException('SMTP configuration error'));

        // Act
        $result = $this->controller->updateEmail($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(400, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('SMTP configuration error', $body['error']['message']);
    }

    public function testUpdateEmailException(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'current@example.com', 'role' => 'player'];
        $newEmail = 'newemail@example.com';

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody(['email' => $newEmail]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(UpdateEmailRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn(['email' => $newEmail]);

        $usersTable = $this->getMockForModel('Users', ['get']);
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willThrowException(new \Exception('Database error'));

        $this->getTableLocator()->set('Users', $usersTable);

        $emailService = $this->createMock(EmailVerificationService::class);

        // Act
        $result = $this->controller->updateEmail($emailService, $validator);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Failed to update email', $body['error']['message']);
    }

    public function testChangePasswordSuccess(): void
    {
        // Arrange
        $oldPassword = 'oldpassword';
        $newPassword = 'newpassword123';
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player', 'name' => 'Test User'];
        $hashedPassword = password_hash($oldPassword, PASSWORD_DEFAULT);

        $user = new User([
            'id' => 1,
            'email' => 'user@example.com',
            'name' => 'Test User',
            'must_change_password' => true,
        ]);

        // Set hashed password directly to bypass the setter
        $user->set('password', $hashedPassword, ['setter' => false]);

        $expectedUserData = [
            'id' => 1,
            'email' => 'user@example.com',
            'name' => 'Test User',
            'must_change_password' => false,
        ];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => $oldPassword,
                'new_password' => $newPassword,
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'current_password' => $oldPassword,
                'new_password' => $newPassword,
            ]);

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $apiAuthService->expects($this->once())
            ->method('userData')
            ->with($currentUser)
            ->willReturn($expectedUserData);

        $userService = $this->createMock(UserService::class);
        $userService->expects($this->once())
            ->method('changePassword')
            ->with(1, $oldPassword, $newPassword);

        $queueService = $this->createMock(QueueService::class);
        $queueService->expects($this->once())
            ->method('push')
            ->with(
                SendPasswordChangedEmailJob::class,
                [
                    'email' => 'user@example.com',
                    'name' => 'Test User',
                ],
            );

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertTrue($body['data']['success']);
        $this->assertEquals('Password changed successfully', $body['data']['message']);
        $this->assertArrayHasKey('user', $body['data']);
    }

    public function testChangePasswordMissingCurrentPassword(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => '',
                'new_password' => 'newpassword123',
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'current_password' => ['Current password is required'],
            ]));

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $userService = $this->createMock(UserService::class);
        $queueService = $this->createMock(QueueService::class);

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
    }

    public function testChangePasswordMissingNewPassword(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => 'oldpassword',
                'new_password' => '',
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'new_password' => ['New password is required'],
            ]));

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $userService = $this->createMock(UserService::class);
        $queueService = $this->createMock(QueueService::class);

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
    }

    public function testChangePasswordTooShort(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => 'oldpassword',
                'new_password' => 'short',
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willThrowException(new ValidationException([
                'new_password' => ['New password must be at least 8 characters'],
            ]));

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $userService = $this->createMock(UserService::class);
        $queueService = $this->createMock(QueueService::class);

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(422, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertArrayHasKey('error', $body);
    }

    public function testChangePasswordIncorrectCurrentPassword(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => 'wrongpassword',
                'new_password' => 'newpassword123',
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'current_password' => 'wrongpassword',
                'new_password' => 'newpassword123',
            ]);

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $userService = $this->createMock(UserService::class);
        $userService->expects($this->once())
            ->method('changePassword')
            ->with(1, 'wrongpassword', 'newpassword123')
            ->willThrowException(new \RuntimeException('Current password is incorrect', 401));

        $queueService = $this->createMock(QueueService::class);

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(401, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Current password is incorrect', $body['error']['message']);
    }

    public function testChangePasswordSaveFailure(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => 'oldpassword',
                'new_password' => 'newpassword123',
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'current_password' => 'oldpassword',
                'new_password' => 'newpassword123',
            ]);

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $userService = $this->createMock(UserService::class);
        $userService->expects($this->once())
            ->method('changePassword')
            ->with(1, 'oldpassword', 'newpassword123')
            ->willThrowException(new \RuntimeException('Failed to update password', 500));

        $queueService = $this->createMock(\App\Service\QueueService::class);
        $queueService->expects($this->never())
            ->method('push');

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Failed to update password', $body['error']['message']);
    }

    public function testChangePasswordException(): void
    {
        // Arrange
        $currentUser = (object) ['id' => 1, 'email' => 'user@example.com', 'role' => 'player'];

        $this->request = $this->request
            ->withAttribute('identity', $currentUser)
            ->withParsedBody([
                'current_password' => 'oldpassword',
                'new_password' => 'newpassword123',
            ]);
        $this->controller = new AuthController($this->request);
        $this->controller->setResponse($this->controller->getResponse()->withCharset('UTF-8'));

        $validator = $this->createMock(ChangePasswordRequest::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->request->getData())
            ->willReturn([
                'current_password' => 'oldpassword',
                'new_password' => 'newpassword123',
            ]);

        $apiAuthService = $this->createMock(ApiAuthService::class);
        $userService = $this->createMock(UserService::class);
        $userService->expects($this->once())
            ->method('changePassword')
            ->with(1, 'oldpassword', 'newpassword123')
            ->willThrowException(new \Exception('Database error'));

        $queueService = $this->createMock(\App\Service\QueueService::class);
        $queueService->expects($this->never())
            ->method('push');

        // Act
        $result = $this->controller->changePassword($apiAuthService, $validator, $userService, $queueService);

        // Assert
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(500, $result->getStatusCode());
        $body = json_decode((string) $result->getBody(), true);
        $this->assertEquals('Failed to change password', $body['error']['message']);
    }
}
