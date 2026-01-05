<?php

declare(strict_types=1);

namespace App\Job;

use App\Mailer\UserMailer;
use Cake\Queue\Job\JobInterface;
use Cake\Queue\Job\Message;
use Interop\Queue\Processor;

/**
 * Job to send password changed notification email
 *
 * This job is queued when a user changes their password to send them
 * a notification email without blocking the HTTP response.
 */
class SendPasswordChangedEmailJob implements JobInterface
{
    /**
     * @param UserMailer $mailer Mailer instance for sending emails
     */
    public function __construct(
        private UserMailer $mailer,
    ) {}

    /**
     * Execute the job
     *
     * @param Message $message Job message containing email and name
     * @return string|null Process result
     */
    public function execute(Message $message): ?string
    {
        $data = $message->getArgument();

        $this->mailer->passwordChanged([
            'email' => $data['email'],
            'name' => $data['name'] ?? 'User',
        ])->setTransport('default')
            ->deliver();

        return Processor::ACK;
    }
}
