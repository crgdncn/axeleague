<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class QuickRegisterService
{
    use LocatorAwareTrait;

    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    /**
     * Quick register a user for a league
     *
     * This is used for walk-in registrations where an admin can quickly create
     * a user account and register them for a league in one step.
     *
     * @param string $email User email
     * @param string $name User name
     * @param int $leagueId League ID
     * @param bool $autoApprove Whether to auto-approve the registration
     * @return array Registration result with user info
     * @throws \RuntimeException If user creation or registration fails
     */
    public function quickRegister(
        string $email,
        string $name,
        int $leagueId,
        bool $autoApprove = false,
    ): array {
        $usersTable = $this->fetchTable('Users');

        // Wrap entire operation in a transaction
        return $usersTable->getConnection()
            ->transactional(function ($connection) use ($email, $name, $leagueId, $autoApprove, $usersTable) {
                $leaguesTable = $this->fetchTable('Leagues');
                $registrationsTable = $this->fetchTable('Registrations');

                // Step 1: Check if user exists
                $user = $usersTable->find()
                    ->where(['email' => $email])
                    ->first();

                $isNewUser = false;

                // Step 2: Create user if doesn't exist
                if (! $user) {
                    $userData = [
                        'email' => $email,
                        'name' => $name,
                        'password' => 'WalkIn2024!',
                        'role' => 'player',
                        'is_active' => true,
                        'email_verified' => true, // Admin-created accounts skip email verification
                        'must_change_password' => true, // Force password change on first login
                    ];

                    $user = $usersTable->newEntity($userData);
                    if (! $usersTable->save($user)) {
                        throw new \RuntimeException('Failed to create user account');
                    }

                    $isNewUser = true;
                }

                // Step 3: Check if user is already registered for this league
                $existingRegistration = $registrationsTable->find()
                    ->where([
                        'user_id' => $user->id,
                        'league_id' => $leagueId,
                    ])
                    ->first();

                if ($existingRegistration) {
                    throw new \RuntimeException('This player is already registered for this league');
                }

                // Step 4: Get league to determine cost
                $league = $leaguesTable->get($leagueId);

                // Step 5: Create registration
                $registration = $this->registrationService->createRegistration(
                    userId: $user->id,
                    leagueId: $leagueId,
                    amount: (float) $league->cost,
                    status: $autoApprove ? 'approved' : 'pending',
                    registrationDate: new DateTime(),
                );

                // Reload with associations for response
                $registration = $registrationsTable->get(
                    $registration->id,
                    contain: ['Users', 'Leagues'],
                );

                return [
                    'registration' => $registration,
                    'is_new_user' => $isNewUser,
                    'temporary_password' => 'WalkIn2024!',
                ];
            });
    }
}
