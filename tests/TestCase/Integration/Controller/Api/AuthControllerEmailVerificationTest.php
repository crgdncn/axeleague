<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Controller\Api;

use App\Model\Entity\User;
use App\Model\Enum\UserRole;
use App\Test\TestCase\Integration\IntegrationTestCase;
use Cake\I18n\DateTime;

class AuthControllerEmailVerificationTest extends IntegrationTestCase
{
    protected array $fixtures = [
        'app.Users',
    ];

    public function testVerifyEmailWithValidToken(): void
    {
        // Arrange - Create a user with a valid verification token
        $futureDate = new DateTime('+1 hour');
        $token = bin2hex(random_bytes(16));

        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'unverified@example.com',
            'password' => 'password123',
            'name' => 'Unverified User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => false,
            'verification_token' => $token,
            'verification_token_expires_at' => $futureDate,
        ]);
        $usersTable->save($user);

        // Act
        $this->get("/api/auth/verify-email?token={$token}");

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertTrue($response['data']['success']);
        $this->assertEquals('Email verified successfully', $response['data']['message']);

        // Verify user is now verified in database
        $updatedUser = $usersTable->get($user->id);
        $this->assertTrue($updatedUser->email_verified);
        $this->assertNotNull($updatedUser->email_verified_at);
        $this->assertNull($updatedUser->verification_token);
    }

    public function testVerifyEmailWithInvalidToken(): void
    {
        // Act
        $this->get('/api/auth/verify-email?token=invalid-token-123');

        // Assert
        $this->assertResponseCode(400);
        $response = $this->getJsonResponse();
        $this->assertFalse($response['data']['success']);
        $this->assertEquals('Invalid verification token', $response['data']['message']);
    }

    public function testVerifyEmailWithExpiredToken(): void
    {
        // Arrange - Create a user with an expired verification token
        $pastDate = new DateTime('-1 hour');
        $token = bin2hex(random_bytes(16));

        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => ($email = $this->faker->email()),
            'password' => 'password123',
            'name' => ($name = $this->faker->name()),
            'role' => UserRole::PLAYER->value,
            'is_active' => true,
            'email_verified' => false,
            'verification_token' => $token,
            'verification_token_expires_at' => $pastDate,
        ]);

        $usersTable->save($user);

        // Act
        $this->get("/api/auth/verify-email?token={$token}");

        // Assert
        $this->assertResponseCode(410); // 410 Gone for expired token
        $response = $this->getJsonResponse();
        $this->assertFalse($response['data']['success']);
        $this->assertStringContainsString('expired', $response['data']['message']);
        $this->assertEquals($email, $response['data']['email']);
    }

    public function testVerifyEmailWithMissingToken(): void
    {
        // Act
        $this->get('/api/auth/verify-email');

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertEquals('Verification token is required', $response['error']['message']);
    }

    public function testResendVerificationEmailWithExistingUnverifiedUser(): void
    {
        // Arrange - Create an unverified user
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => ($email = $this->faker->email()),
            'password' => 'password123',
            'name' => 'Unverified User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => false,
        ]);
        $usersTable->save($user);

        // Act
        $this->post('/api/auth/resend-verification', [
            'email' => $email,
        ]);

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertTrue($response['data']['success']);
        $this->assertStringContainsString('verification email has been sent', $response['data']['message']);

        // Verify token was generated
        $updatedUser = $usersTable->get($user->id);
        $this->assertNotNull($updatedUser->verification_token);
        $this->assertNotNull($updatedUser->verification_token_expires_at);
    }

    public function testResendVerificationEmailWithNonExistentEmail(): void
    {
        // Act - Email enumeration prevention: always returns success
        $this->post('/api/auth/resend-verification', [
            'email' => 'nonexistent@example.com',
        ]);

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertTrue($response['data']['success']);
        $this->assertStringContainsString('verification email has been sent', $response['data']['message']);
    }

    public function testResendVerificationEmailWithMissingEmail(): void
    {
        // Act
        $this->post('/api/auth/resend-verification', []);

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertEquals('Email is required', $response['error']['message']);
    }

    public function testUpdateEmailWithValidNewEmail(): void
    {
        // Arrange - Create and authenticate a user
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'old@example.com',
            'password' => 'password123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user);

        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/update-email', [
            'email' => 'new@example.com',
        ]);

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertTrue($response['data']['success']);
        $this->assertStringContainsString('Verification email sent', $response['data']['message']);

        // Verify pending_email was set and token generated
        $updatedUser = $usersTable->get($user->id);
        $this->assertEquals('new@example.com', $updatedUser->pending_email);
        $this->assertNotNull($updatedUser->verification_token);
        $this->assertEquals('old@example.com', $updatedUser->email); // Old email still active
    }

    public function testUpdateEmailWithExistingEmail(): void
    {
        // Arrange - Create two users
        $usersTable = $this->getTableLocator()->get('Users');

        $user1 = $usersTable->newEntity([
            'email' => 'user1@example.com',
            'password' => 'password123',
            'name' => 'User 1',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user1);

        $user2 = $usersTable->newEntity([
            'email' => 'user2@example.com',
            'password' => 'password123',
            'name' => 'User 2',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user2);

        $this->loginAsUser($user1);

        // Act - Try to change to user2's email
        $this->put('/api/auth/update-email', [
            'email' => 'user2@example.com',
        ]);

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertStringContainsString('already in use', $response['error']['message']);
    }

    public function testUpdateEmailWithoutAuthentication(): void
    {
        // Act
        $this->put('/api/auth/update-email', [
            'email' => 'new@example.com',
        ]);

        // Assert
        $this->assertResponseCode(401);
    }

    public function testUpdateEmailWithMissingEmail(): void
    {
        // Arrange
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user);

        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/update-email', []);

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertEquals('Email is required', $response['error']['message']);
    }

    public function testUpdateEmailWithInvalidEmailFormat(): void
    {
        // Arrange
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user);

        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/update-email', [
            'email' => 'not-an-email',
        ]);

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertEquals('Please provide a valid email address', $response['error']['message']);
    }

    public function testChangePasswordSuccessfully(): void
    {
        // Arrange
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'test@example.com',
            'password' => 'oldpassword123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
            'must_change_password' => true,
        ]);
        $usersTable->save($user);

        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'newpassword456',
        ]);

        // Assert
        $this->assertResponseOk();
        $response = $this->getJsonResponse();
        $this->assertTrue($response['data']['success']);
        $this->assertEquals('Password changed successfully', $response['data']['message']);
        $this->assertFalse($response['data']['user']['must_change_password']);

        // Verify password was actually changed
        $updatedUser = $usersTable->get($user->id);
        $this->assertTrue(password_verify('newpassword456', $updatedUser->password));
        $this->assertFalse(password_verify('oldpassword123', $updatedUser->password));
        $this->assertFalse($updatedUser->must_change_password);
    }

    public function testChangePasswordWithIncorrectCurrentPassword(): void
    {
        // Arrange
        $usersTable = $this->getTableLocator()->get('Users');

        /**
         * @var User $user
         */
        $user = $usersTable->newEntity([
            'email' => 'test@example.com',
            'password' => 'correctpassword',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);


        $usersTable->save($user);
        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/change-password', [
            'current_password' => 'wrongpassword',
            'new_password' => 'newpassword456',
        ]);

        // Assert
        $this->assertResponseCode(401);
        $response = $this->getJsonResponse();
        $this->assertEquals('Current password is incorrect', $response['error']['message']);
    }

    public function testChangePasswordWithShortNewPassword(): void
    {
        // Arrange
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'test@example.com',
            'password' => 'oldpassword123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user);

        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'short',
        ]);

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertStringContainsString('at least 8 characters', $response['error']['message']);
    }

    public function testChangePasswordWithoutAuthentication(): void
    {
        // Act
        $this->put('/api/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'newpassword456',
        ]);

        // Assert
        $this->assertResponseCode(401);
    }

    public function testChangePasswordWithMissingFields(): void
    {
        // Arrange
        $usersTable = $this->getTableLocator()->get('Users');
        $user = $usersTable->newEntity([
            'email' => 'test@example.com',
            'password' => 'password123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
            'email_verified' => true,
        ]);
        $usersTable->save($user);

        $this->loginAsUser($user);

        // Act
        $this->put('/api/auth/change-password', [
            'current_password' => 'password123',
        ]);

        // Assert
        $this->assertResponseCode(422);
        $response = $this->getJsonResponse();
        $this->assertStringContainsString('required', $response['error']['message']);
    }
}
