<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Mailer;

use App\Mailer\UserMailer;
use Cake\TestSuite\TestCase;

class UserMailerTest extends TestCase
{
    private UserMailer $mailer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mailer = new UserMailer();
    }

    public function testPasswordChangedSetsCorrectRecipient(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $this->assertEquals(['user@example.com' => 'user@example.com'], $result->getTo());
    }

    public function testPasswordChangedSetsCorrectSubject(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $this->assertEquals('Password Changed - Durham Axe League', $result->getSubject());
    }

    public function testPasswordChangedSetsEmailFormatToBoth(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $this->assertEquals('both', $result->getEmailFormat());
    }

    public function testPasswordChangedSetsCorrectViewVars(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $viewVars = $result->viewBuilder()->getVars();
        $this->assertArrayHasKey('name', $viewVars);
        $this->assertEquals('Test User', $viewVars['name']);
    }

    public function testPasswordChangedSetsCorrectTemplate(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $viewBuilder = $result->viewBuilder();
        $this->assertEquals('password_changed', $viewBuilder->getTemplate());
    }

    public function testPasswordChangedSetsCorrectLayout(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $viewBuilder = $result->viewBuilder();
        $this->assertEquals('default', $viewBuilder->getLayout());
    }

    public function testPasswordChangedReturnsMailerInstance(): void
    {
        // Act
        $result = $this->mailer->passwordChanged([
            'email' => 'user@example.com',
            'name' => 'Test User',
        ]);

        // Assert
        $this->assertInstanceOf(UserMailer::class, $result);
        $this->assertSame($this->mailer, $result);
    }
}
