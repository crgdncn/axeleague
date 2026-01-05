<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\ApiAuthService;
use App\Service\Interface\AuthTokenInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class ApiAuthServiceTest extends TestCase
{
    private ApiAuthService $service;
    private AuthTokenInterface|MockObject $tokenService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tokenService = $this->createMock(AuthTokenInterface::class);
        $this->service = new ApiAuthService($this->tokenService);
    }

    protected function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testAuthenticateThrowsExceptionWhenUserNotFound(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'nonexistent@example.com', 'is_active' => true])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid credentials');
        $this->expectExceptionCode(422);

        // Act
        $this->service->authenticate('nonexistent@example.com', 'password123');
    }

    public function testAuthenticateThrowsExceptionWhenPasswordInvalid(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'password' => password_hash('correctpassword', PASSWORD_DEFAULT),
            'is_active' => true,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'test@example.com', 'is_active' => true])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid credentials');
        $this->expectExceptionCode(422);

        // Act
        $this->service->authenticate('test@example.com', 'wrongpassword');
    }

    public function testAuthenticateSuccessfully(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $password = 'password123';
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $user = new User();
        $user->id = 1;
        $user->email = 'test@example.com';
        $user->name = 'Test User';
        $user->role = 'player';
        $user->is_active = true;
        // Use set() with setter => false to bypass the password hashing in the entity
        $user->set('password', $hashedPassword, ['setter' => false]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'test@example.com', 'is_active' => true])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->tokenService->expects($this->once())
            ->method('generateToken')
            ->with($user)
            ->willReturn('test-token-123');

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->authenticate('test@example.com', $password);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertEquals('test-token-123', $result['token']);
        $this->assertEquals(1, $result['user']['id']);
        $this->assertEquals('test@example.com', $result['user']['email']);
        $this->assertEquals('Test User', $result['user']['name']);
        $this->assertEquals('player', $result['user']['role']);
    }

    public function testRegisterUserThrowsExceptionWhenEmailEmpty(): void
    {
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to register user');

        // Act
        $this->service->registerUser(
            email: '',
            password: 'password123',
            name: 'Test User',
        );
    }

    public function testRegisterUserThrowsExceptionWhenUserAlreadyExists(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $existingUser = new User([
            'id' => 1,
            'email' => 'existing@example.com',
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'existing@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($existingUser);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('User already exists');

        // Act
        $this->service->registerUser(
            'existing@example.com',
            'password123',
            'Test User',
        );
    }

    public function testRegisterUserThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'newEntity', 'save']);

        // Mock the find query for existing user check
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'newuser@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Mock the newEntity and save
        $user = new User([
            'email' => 'newuser@example.com',
            'name' => 'New User',
        ]);

        $usersTable->expects($this->once())
            ->method('newEntity')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn(false);

        $this->getTableLocator()->set('Users', $usersTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to register user');

        // Act
        $this->service->registerUser(...[
            'email' => 'newuser@example.com',
            'name' => 'New User',
            'password' => 'password123',
        ]);
    }

    public function testRegisterUserSuccessfully(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'newEntity', 'save', 'get']);

        // Mock the find query for existing user check
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'newuser@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Mock the newEntity and save
        $user = new User([
            'id' => 1,
            'email' => 'newuser@example.com',
            'name' => 'New User',
            'role' => 'player',
            'is_active' => true,
        ]);

        $usersTable->expects($this->once())
            ->method('newEntity')
            ->with($this->callback(function ($data) {
                return $data['email'] === 'newuser@example.com'
                    && $data['is_active'] === true;
            }))
            ->willReturn($user);

        // save() is called twice: once for user creation, once for verification token
        $usersTable->expects($this->exactly(2))
            ->method('save')
            ->with($user)
            ->willReturn($user);

        // Mock get() which is called by userData()
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $this->tokenService->expects($this->once())
            ->method('generateToken')
            ->with($user)
            ->willReturn('test-token-456');

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->registerUser(...[
            'email' => 'newuser@example.com',
            'name' => 'New User',
            'password' => 'password123',
        ]);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertEquals('test-token-456', $result['token']);
    }

    public function testRegisterUserSetsDefaultIsActiveTrue(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'newEntity', 'save', 'get']);

        // Mock the find query for existing user check
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'name' => 'Test',
            'role' => 'player',
            'is_active' => true,
        ]);

        // Verify is_active is set to true by default
        $usersTable->expects($this->once())
            ->method('newEntity')
            ->with($this->callback(function ($data) {
                return $data['is_active'] === true;
            }))
            ->willReturn($user);

        // save() is called twice: once for user creation, once for verification token
        $usersTable->expects($this->exactly(2))
            ->method('save')
            ->willReturn($user);

        // Mock get() which is called by userData()
        $usersTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($user);

        $this->tokenService->expects($this->once())
            ->method('generateToken')
            ->willReturn('token');

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $this->service->registerUser(...[
            'email' => 'test@example.com',
            'name' => 'Test',
            'password' => 'password123',
        ]);

        // Assert - verified via callback
        $this->assertTrue(true);
    }
}
