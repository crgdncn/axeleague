<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\Entity\EmailVerificationService;
use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionClass;

class EmailVerificationServiceTest extends TestCase
{
    private EmailVerificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EmailVerificationService();

        // Set test configuration
        Configure::write('VerificationToken.expiration', 86400);
    }

    protected function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testSendVerificationEmailGeneratesTokenAndSavesUser(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['save']);

        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedUser) {
                return $savedUser->verification_token !== null
                    && $savedUser->verification_token_expires_at !== null
                    && strlen($savedUser->verification_token) > 0;
            }))
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->sendVerificationEmail($user);

        // Assert
        $this->assertTrue($result);
        $this->assertNotNull($user->verification_token);
        $this->assertNotNull($user->verification_token_expires_at);
    }

    public function testSendVerificationEmailReturnsFalseWhenSaveFails(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['save']);

        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        $usersTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->sendVerificationEmail($user);

        // Assert
        $this->assertFalse($result);
    }

    public function testVerifyEmailWithValidToken(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $futureDate = new DateTime('+1 hour');
        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'verification_token' => 'valid-token-123',
            'verification_token_expires_at' => $futureDate,
            'email_verified' => false,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'valid-token-123'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedUser) {
                return $savedUser->email_verified === true
                    && $savedUser->email_verified_at !== null
                    && $savedUser->verification_token === null;
            }))
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->verifyEmail('valid-token-123');

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals('Email verified successfully', $result['message']);
        $this->assertNotNull($result['user']);
    }

    public function testVerifyEmailWithInvalidToken(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'invalid-token'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->verifyEmail('invalid-token');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid verification token', $result['message']);
        $this->assertNull($result['user']);
    }

    public function testVerifyEmailWithExpiredToken(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $pastDate = new DateTime('-1 hour');
        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'verification_token' => 'expired-token-123',
            'verification_token_expires_at' => $pastDate,
            'email_verified' => false,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'expired-token-123'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->verifyEmail('expired-token-123');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('expired', $result['message']);
        $this->assertEquals('test@example.com', $result['email']);
    }

    public function testResendVerificationEmailWithExistingUser(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'name' => 'Test User',
            'email_verified' => false,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'test@example.com', 'email_verified' => false])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service
            ->resendVerificationEmail('test@example.com');

        // Assert
        $this->assertTrue($result);
    }

    public function testResendVerificationEmailWithNonExistentUser(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'nonexistent@example.com', 'email_verified' => false])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);
        $this->expectException(\RuntimeException::class);

        // Act
        $result = $this->service->resendVerificationEmail('nonexistent@example.com');

        // Assert
        //        $this->assertFalse($result);
    }

    public function testInitiateEmailChangeWithNewEmail(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $user = new User([
            'id' => 1,
            'email' => 'old@example.com',
            'name' => 'Test User',
        ]);

        // Check if new email already exists
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'new@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedUser) {
                return $savedUser->pending_email === 'new@example.com'
                    && $savedUser->verification_token !== null;
            }))
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->initiateEmailChange($user, 'new@example.com');

        // Assert
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Verification email sent', $result['message']);
    }

    public function testInitiateEmailChangeWithExistingEmail(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $user = new User([
            'id' => 1,
            'email' => 'old@example.com',
            'name' => 'Test User',
        ]);

        $existingUser = new User([
            'id' => 2,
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

        // Act
        $result = $this->service->initiateEmailChange($user, 'existing@example.com');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('already in use', $result['message']);
    }

    public function testCompleteEmailChangeWithValidToken(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $futureDate = new DateTime('+1 hour');
        $user = new User([
            'id' => 1,
            'email' => 'old@example.com',
            'pending_email' => 'new@example.com',
            'verification_token' => 'valid-token-123',
            'verification_token_expires_at' => $futureDate,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'valid-token-123'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('whereNotNull')
            ->with('pending_email')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedUser) {
                return $savedUser->email === 'new@example.com'
                    && $savedUser->pending_email === null
                    && $savedUser->email_verified === true;
            }))
            ->willReturn($user);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->completeEmailChange('valid-token-123');

        // Assert
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('updated successfully', $result['message']);
    }

    public function testGenerateVerificationTokenCreatesSecureToken(): void
    {
        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('generateVerificationToken');
        $method->setAccessible(true);

        // Act
        $token1 = $method->invoke($this->service);
        $token2 = $method->invoke($this->service);

        // Assert
        $this->assertIsString($token1);
        $this->assertGreaterThan(40, strlen($token1)); // Base64 of 32 bytes is ~43 chars
        $this->assertNotEquals($token1, $token2); // Tokens should be unique
        // URL-safe check
        $this->assertStringNotContainsString('+', $token1);
        $this->assertStringNotContainsString('/', $token1);
        $this->assertStringNotContainsString('=', $token1);
    }

    public function testGenerateTokenExpirationReturns24HoursFromNow(): void
    {
        // Ensure configuration is set
        Configure::write('VerificationToken.expiration', 86400);

        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('generateTokenExpiration');
        $method->setAccessible(true);

        // Act
        $before = new DateTime('+23 hours 59 minutes');
        $expiration = $method->invoke($this->service);
        $after = new DateTime('+24 hours 1 minute');

        // Assert
        $this->assertInstanceOf(DateTime::class, $expiration);
        $this->assertGreaterThanOrEqual($before, $expiration);
        $this->assertLessThanOrEqual($after, $expiration);
    }

    public function testIsTokenValidReturnsTrueForValidToken(): void
    {
        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('isTokenValid');
        $method->setAccessible(true);

        // Act
        $futureDate = new DateTime('+1 hour');
        $result = $method->invoke($this->service, 'some-token', $futureDate);

        // Assert
        $this->assertTrue($result);
    }

    public function testIsTokenValidReturnsFalseForExpiredToken(): void
    {
        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('isTokenValid');
        $method->setAccessible(true);

        // Act
        $pastDate = new DateTime('-1 hour');
        $result = $method->invoke($this->service, 'some-token', $pastDate);

        // Assert
        $this->assertFalse($result);
    }

    public function testIsTokenValidReturnsFalseForNullToken(): void
    {
        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('isTokenValid');
        $method->setAccessible(true);

        // Act
        $futureDate = new DateTime('+1 hour');
        $result = $method->invoke($this->service, null, $futureDate);

        // Assert
        $this->assertFalse($result);
    }

    public function testIsTokenValidReturnsFalseForNullExpiration(): void
    {
        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('isTokenValid');
        $method->setAccessible(true);

        // Act
        $result = $method->invoke($this->service, 'some-token', null);

        // Assert
        $this->assertFalse($result);
    }

    public function testClearVerificationTokenClearsAllTokenFields(): void
    {
        // Use reflection to access protected method
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('clearVerificationToken');
        $method->setAccessible(true);

        // Arrange
        $user = new User([
            'verification_token' => 'token-123',
            'verification_token_expires_at' => new DateTime(),
        ]);

        // Act
        $method->invoke($this->service, $user);

        // Assert
        $this->assertNull($user->verification_token);
        $this->assertNull($user->verification_token_expires_at);
    }

    public function testNeedsVerificationReturnsTrueForUnverifiedUser(): void
    {
        // Arrange
        $user = new User(['email_verified' => false]);

        // Act
        $result = $this->service->needsVerification($user);

        // Assert
        $this->assertTrue($result);
    }

    public function testNeedsVerificationReturnsFalseForVerifiedUser(): void
    {
        // Arrange
        $user = new User(['email_verified' => true]);

        // Act
        $result = $this->service->needsVerification($user);

        // Assert
        $this->assertFalse($result);
    }

    public function testCompleteEmailChangeWithInvalidToken(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'invalid-token'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('whereNotNull')
            ->with('pending_email')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->completeEmailChange('invalid-token');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid verification token', $result['message']);
    }

    public function testCompleteEmailChangeWithExpiredToken(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $pastDate = new DateTime('-1 hour');
        $user = new User([
            'id' => 1,
            'email' => 'old@example.com',
            'pending_email' => 'new@example.com',
            'verification_token' => 'expired-token',
            'verification_token_expires_at' => $pastDate,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'expired-token'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('whereNotNull')
            ->with('pending_email')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->completeEmailChange('expired-token');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Verification token has expired', $result['message']);
    }

    public function testCompleteEmailChangeFailsOnSave(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $futureDate = new DateTime('+1 hour');
        $user = new User([
            'id' => 1,
            'email' => 'old@example.com',
            'pending_email' => 'new@example.com',
            'verification_token' => 'valid-token',
            'verification_token_expires_at' => $futureDate,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('whereNotNull')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->completeEmailChange('valid-token');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Failed to update email address', $result['message']);
    }

    public function testVerifyEmailFailsOnSave(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $futureDate = new DateTime('+1 hour');
        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'verification_token' => 'valid-token',
            'verification_token_expires_at' => $futureDate,
            'email_verified' => false,
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['verification_token' => 'valid-token'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn($user);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->verifyEmail('valid-token');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Failed to verify email', $result['message']);
    }

    public function testResendVerificationEmailWithUserNotFound(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'test@example.com', 'email_verified' => false])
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
        $this->expectExceptionMessage('User not found with unverified email');

        // Act
        $this->service->resendVerificationEmail('test@example.com');
    }

    public function testResendVerificationEmailWithAlreadyVerifiedUserEdgeCase(): void
    {
        // Arrange - This tests the redundant check on line 123-125
        // Even though the query filters by email_verified=false, test the edge case
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find']);

        $user = new User([
            'id' => 1,
            'email' => 'test@example.com',
            'email_verified' => true, // Already verified (shouldn't happen due to query filter)
        ]);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'test@example.com', 'email_verified' => false])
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
        $this->expectExceptionMessage('Email is already verified');

        // Act
        $this->service->resendVerificationEmail('test@example.com');
    }

    public function testInitiateEmailChangeFailsOnSave(): void
    {
        // Arrange
        /** @var UsersTable&MockObject $usersTable */
        $usersTable = $this->getMockForModel('Users', ['find', 'save']);

        $user = new User([
            'id' => 1,
            'email' => 'old@example.com',
        ]);

        // Check if new email already exists
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['email' => 'new@example.com'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $usersTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $usersTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Users', $usersTable);

        // Act
        $result = $this->service->initiateEmailChange($user, 'new@example.com');

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Failed to save user data', $result['message']);
    }
}
