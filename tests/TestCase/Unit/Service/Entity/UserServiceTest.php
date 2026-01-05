<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Model\Table\UsersTable;
use App\Service\Entity\UserService;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class UserServiceTest extends TestCase
{
    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new UserService();
    }

    protected function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    // ========== updateProfile() method tests ==========

    public function testUpdateProfileSuccess(): void
    {
        // Arrange
        $userId = 1;

        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get', 'patchEntity', 'save']);

        $user = new Entity([
            'id' => 1,
            'email' => 'user@example.com',
            'name' => 'Old Name',
            'role' => 'player',
            'email_verified' => true,
            'must_change_password' => false,
        ]);

        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('patchEntity')
            ->with($user, ['name' => 'Updated Name'])
            ->willReturnCallback(function ($entity, $data) {
                $entity->name = $data['name'];

                return $entity;
            });

        $usersTable->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn($user);

        // Act
        $result = $this->service->updateProfile(
            userId: $userId,
            name: 'Updated Name',
        );

        // Assert
        $this->assertEquals(1, $result['id']);
        $this->assertEquals('user@example.com', $result['email']);
        $this->assertEquals('Updated Name', $result['name']);
        $this->assertEquals('player', $result['role']);
        $this->assertTrue($result['email_verified']);
        $this->assertFalse($result['must_change_password']);
    }

    public function testUpdateProfileThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        $userId = 1;

        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get', 'patchEntity', 'save']);

        $user = new Entity([
            'id' => 1,
            'email' => 'user@example.com',
            'name' => 'Old Name',
            'role' => 'player',
        ]);

        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('patchEntity')
            ->with($user, ['name' => 'Updated Name'])
            ->willReturnCallback(function ($entity, $data) {
                $entity->name = $data['name'];

                return $entity;
            });

        $usersTable->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn(false);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to update profile');

        // Act
        $this->service->updateProfile(
            userId: $userId,
            name: 'Updated Name',
        );
    }

    // ========== changePassword() method tests ==========

    public function testChangePasswordSuccess(): void
    {
        // Arrange
        $userId = 1;
        $currentPassword = 'oldpassword123';
        $newPassword = 'newpassword456';
        $hashedPassword = password_hash($currentPassword, PASSWORD_DEFAULT);

        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get', 'save']);

        $user = new Entity([
            'id' => 1,
            'email' => 'user@example.com',
            'password' => $hashedPassword,
            'must_change_password' => true,
        ]);

        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn($user);

        // Act
        $this->service->changePassword($userId, $currentPassword, $newPassword);

        // Assert - verify password and flag were updated
        $this->assertEquals($newPassword, $user->password);
        $this->assertFalse($user->must_change_password);
    }

    public function testChangePasswordThrowsExceptionWhenCurrentPasswordIncorrect(): void
    {
        // Arrange
        $userId = 1;
        $currentPassword = 'wrongpassword';
        $newPassword = 'newpassword456';
        $hashedPassword = password_hash('correctpassword', PASSWORD_DEFAULT);

        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get']);

        $user = new Entity([
            'id' => 1,
            'email' => 'user@example.com',
            'password' => $hashedPassword,
        ]);

        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Current password is incorrect');
        $this->expectExceptionCode(401);

        // Act
        $this->service->changePassword($userId, $currentPassword, $newPassword);
    }

    public function testChangePasswordThrowsExceptionWhenSaveFails(): void
    {
        // Arrange
        $userId = 1;
        $currentPassword = 'oldpassword123';
        $newPassword = 'newpassword456';
        $hashedPassword = password_hash($currentPassword, PASSWORD_DEFAULT);

        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['get', 'save']);

        $user = new Entity([
            'id' => 1,
            'email' => 'user@example.com',
            'password' => $hashedPassword,
            'must_change_password' => true,
        ]);

        $usersTable->expects($this->once())
            ->method('get')
            ->with($userId)
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($user)
            ->willReturn(false);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to update password');
        $this->expectExceptionCode(400);

        // Act
        $this->service->changePassword($userId, $currentPassword, $newPassword);
    }
}
