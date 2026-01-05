<?php

declare(strict_types=1);

namespace App\Mailer;

use Cake\Mailer\Mailer;

class UserMailer extends Mailer
{
    /**
     * Send email verification
     *
     * @param array $data Email data (email, name, verificationUrl)
     * @return $this
     */
    public function verification(array $data): static
    {
        $this->setTo($data['email'])
            ->setSubject('Verify Your Email - Durham Axe League')
            ->setEmailFormat('both') // Send both HTML and text
            ->setViewVars([
                'name' => $data['name'],
                'verificationUrl' => $data['verificationUrl'],
            ])
            ->viewBuilder()
                ->setTemplate('verification')
                ->setLayout('default');

        return $this;
    }

    /**
     * Send email change verification
     *
     * @param array $data Email data (newEmail, oldEmail, name, verificationUrl)
     * @return $this
     */
    public function emailChange(array $data): static
    {
        $this->setTo($data['newEmail'])
            ->setSubject('Confirm Email Change - Durham Axe League')
            ->setEmailFormat('both')
            ->setViewVars([
                'name' => $data['name'],
                'oldEmail' => $data['oldEmail'],
                'newEmail' => $data['newEmail'],
                'verificationUrl' => $data['verificationUrl'],
            ])
            ->viewBuilder()
                ->setTemplate('email_change')
                ->setLayout('default');

        return $this;
    }

    /**
     * Send password changed notification
     *
     * @param array $data Email data (email, name)
     * @return $this
     */
    public function passwordChanged(array $data): static
    {
        $this->setTo($data['email'])
            ->setSubject('Password Changed - Durham Axe League')
            ->setEmailFormat('both')
            ->setViewVars([
                'name' => $data['name'],
            ])
            ->viewBuilder()
                ->setTemplate('password_changed')
                ->setLayout('default');

        return $this;
    }
}
