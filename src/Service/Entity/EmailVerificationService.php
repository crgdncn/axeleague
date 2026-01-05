<?php

declare(strict_types=1);

namespace App\Service\Entity;

use App\Mailer\UserMailer;
use App\Model\Entity\User;
use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class EmailVerificationService
{
    use LocatorAwareTrait;

    /**
     * Send verification email to user
     *
     * @param User $user The user to send verification email to
     * @return bool True if email was sent successfully
     */
    public function sendVerificationEmail(User $user): bool
    {
        // Generate verification token and expiration
        $user->verification_token = $this->generateVerificationToken();
        $user->verification_token_expires_at = $this->generateTokenExpiration();

        $usersTable = $this->fetchTable('Users');
        if (! $usersTable->save($user)) {
            return false;
        }

        // Build verification URL
        $frontendUrl = Configure::read('Email.default.from')[0] ?? env('FRONTEND_URL', 'http://localhost:3000');
        $verificationUrl = rtrim($frontendUrl, '/') . '/auth/verify-email?token=' . $user->verification_token;

        // Send email
        $mailer = new UserMailer();
        $mailer->verification([
            'email' => $user->email,
            'name' => $user->name ?? 'User',
            'verificationUrl' => $verificationUrl,
        ])->setTransport('default')
            ->deliver();

        return true;
    }

    /**
     * Verify email using token
     *
     * @param string $token The verification token
     * @return array Result array with success status, message, and user
     */
    public function verifyEmail(string $token): array
    {
        $usersTable = $this->fetchTable('Users');

        $user = $usersTable->find()
            ->where(['verification_token' => $token])
            ->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => 'Invalid verification token',
                'user' => null,
            ];
        }

        // Check if token is expired
        if (! $this->isTokenValid($user->verification_token, $user->verification_token_expires_at)) {
            return [
                'success' => false,
                'message' => 'Verification token has expired. Please request a new verification email.',
                'user' => null,
                'email' => $user->email,
            ];
        }

        // Mark email as verified
        $user->email_verified = true;
        $user->email_verified_at = new DateTime();

        // Clear verification token
        $this->clearVerificationToken($user);

        if (! $usersTable->save($user)) {
            return [
                'success' => false,
                'message' => 'Failed to verify email',
                'user' => null,
            ];
        }

        return [
            'success' => true,
            'message' => 'Email verified successfully',
            'user' => $user,
        ];
    }

    /**
     * Resend verification email
     *
     * @param string $email The user's email address
     * @return bool True if email was sent successfully
     * @throws \RuntimeException If user is already verified or not found
     */
    public function resendVerificationEmail(string $email): bool
    {
        $usersTable = $this->fetchTable('Users');

        $user = $usersTable->find()
            ->where(['email' => $email, 'email_verified' => false])
            ->first();

        if (! $user) {
            throw new \RuntimeException('User not found with unverified email', 404);
        }

        if ($user->email_verified) {
            throw new \RuntimeException('Email is already verified', 422);
        }

        return $this->sendVerificationEmail($user);
    }

    /**
     * Initiate email change (send verification to new email)
     *
     * @param User $user The user changing their email
     * @param string $newEmail The new email address
     * @return array Result array with success status and message
     */
    public function initiateEmailChange(User $user, string $newEmail): array
    {
        $usersTable = $this->fetchTable('Users');

        // Check if new email is already in use
        $existingUser = $usersTable->find()
            ->where(['email' => $newEmail])
            ->first();

        if ($existingUser && $existingUser->id !== $user->id) {
            return [
                'success' => false,
                'message' => 'Email address is already in use',
            ];
        }

        // Store pending email and generate verification token
        $user->pending_email = $newEmail;
        $user->verification_token = $this->generateVerificationToken();
        $user->verification_token_expires_at = $this->generateTokenExpiration();

        if (! $usersTable->save($user)) {
            return [
                'success' => false,
                'message' => 'Failed to save user data',
            ];
        }

        // Build verification URL
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');
        $verificationUrl = rtrim($frontendUrl, '/') . '/auth/verify-email?token=' . $user->verification_token;

        // Send email to NEW address
        $mailer = new UserMailer();
        $mailer->emailChange([
            'newEmail' => $newEmail,
            'oldEmail' => $user->email,
            'name' => $user->name ?? 'User',
            'verificationUrl' => $verificationUrl,
        ])->setTransport('default')
            ->deliver();

        return [
            'success' => true,
            'message' => 'Verification email sent to new address',
        ];
    }

    /**
     * Complete email change after verification
     *
     * @param string $token The verification token
     * @return array Result array with success status and message
     */
    public function completeEmailChange(string $token): array
    {
        $usersTable = $this->fetchTable('Users');

        $user = $usersTable->find()
            ->where(['verification_token' => $token])
            ->whereNotNull('pending_email')
            ->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => 'Invalid verification token',
            ];
        }

        // Check if token is expired
        if (! $this->isTokenValid($user->verification_token, $user->verification_token_expires_at)) {
            return [
                'success' => false,
                'message' => 'Verification token has expired',
            ];
        }

        // Update email address
        $user->email = $user->pending_email;
        $user->pending_email = null;
        $user->email_verified = true;
        $user->email_verified_at = new DateTime();

        // Clear verification token
        $this->clearVerificationToken($user);

        if (! $usersTable->save($user)) {
            return [
                'success' => false,
                'message' => 'Failed to update email address',
            ];
        }

        return [
            'success' => true,
            'message' => 'Email address updated successfully',
            'user' => $user,
        ];
    }

    /**
     * Check if user needs to verify email
     *
     * @param User $user The user to check
     * @return bool True if user needs verification
     */
    public function needsVerification(User $user): bool
    {
        return ! $user->email_verified;
    }

    /**
     * Generate cryptographically secure verification token
     *
     * @return string URL-safe base64-encoded token
     */
    private function generateVerificationToken(): string
    {
        // Generate 32 bytes of cryptographically secure random data
        $randomBytes = random_bytes(32);

        // Encode as URL-safe base64 (replace +/= with -_~)
        return strtr(base64_encode($randomBytes), '+/=', '-_~');
    }

    /**
     * Generate token expiration (24 hours from now)
     *
     * @return DateTime Expiration datetime
     */
    private function generateTokenExpiration(): DateTime
    {
        $expirationSeconds = (int) Configure::read('VerificationToken.expiration', 86400);

        // Use string format for DateTime constructor for more reliable time addition
        return new DateTime("+{$expirationSeconds} seconds");
    }

    /**
     * Validate token is not expired
     *
     * @param string|null $token The token to validate
     * @param DateTime|null $expiresAt The expiration datetime
     * @return bool True if token is valid and not expired
     */
    private function isTokenValid(?string $token, ?DateTime $expiresAt): bool
    {
        if (empty($token) || $expiresAt === null) {
            return false;
        }

        $now = new DateTime();

        return $now < $expiresAt;
    }

    /**
     * Clear verification token from user
     *
     * @param User $user The user to clear token from
     * @return bool True if successful
     */
    private function clearVerificationToken(User $user): bool
    {
        $user->verification_token = null;
        $user->verification_token_expires_at = null;

        return true;
    }
}
