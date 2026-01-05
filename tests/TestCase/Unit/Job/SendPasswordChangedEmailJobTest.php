<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Job;

use App\Job\SendPasswordChangedEmailJob;
use App\Mailer\UserMailer;
use Cake\Queue\Job\Message;
use Cake\TestSuite\TestCase;
use Interop\Queue\Processor;

class SendPasswordChangedEmailJobTest extends TestCase
{
    public function testExecuteSendsPasswordChangedEmail(): void
    {
        // Arrange
        $data = [
            'email' => 'user@example.com',
            'name' => 'Test User',
        ];

        $message = $this->createMock(Message::class);
        $message->expects($this->once())
            ->method('getArgument')
            ->willReturn($data);

        $mailer = $this->createMock(UserMailer::class);
        $mailer->expects($this->once())
            ->method('passwordChanged')
            ->with([
                'email' => 'user@example.com',
                'name' => 'Test User',
            ])
            ->willReturnSelf();

        $mailer->expects($this->once())
            ->method('setTransport')
            ->with('default')
            ->willReturnSelf();

        $mailer->expects($this->once())
            ->method('deliver');

        $job = new SendPasswordChangedEmailJob($mailer);

        // Act
        $result = $job->execute($message);

        // Assert
        $this->assertEquals(Processor::ACK, $result);
    }

    public function testExecuteHandlesMissingName(): void
    {
        // Arrange - data without name
        $data = [
            'email' => 'user@example.com',
        ];

        $message = $this->createMock(Message::class);
        $message->expects($this->once())
            ->method('getArgument')
            ->willReturn($data);

        $mailer = $this->createMock(UserMailer::class);
        $mailer->expects($this->once())
            ->method('passwordChanged')
            ->with([
                'email' => 'user@example.com',
                'name' => 'User', // Should default to 'User'
            ])
            ->willReturnSelf();

        $mailer->expects($this->once())
            ->method('setTransport')
            ->with('default')
            ->willReturnSelf();

        $mailer->expects($this->once())
            ->method('deliver');

        $job = new SendPasswordChangedEmailJob($mailer);

        // Act
        $result = $job->execute($message);

        // Assert
        $this->assertEquals(Processor::ACK, $result);
    }

}
