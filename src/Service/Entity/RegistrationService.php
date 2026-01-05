<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class RegistrationService
{
    use LocatorAwareTrait;

    public function getRegistrations(?object $user = null): array
    {
        $registrationsTable = $this->fetchTable('Registrations');

        $query = $registrationsTable->find()
            ->contain(['Users', 'Leagues']);

        // Non-admins can only see their own registrations
        if ($user && $user->role !== 'admin') {
            $query->where(['Registrations.user_id' => $user->id]);
        }

        return $query->toArray();
    }

    public function createRegistration(
        int $userId,
        int $leagueId,
        float $amount,
        string $status = 'pending',
        ?DateTime $registrationDate = null,
    ): object {
        $registrationsTable = $this->fetchTable('Registrations');

        $data = [
            'user_id' => $userId,
            'league_id' => $leagueId,
            'amount' => $amount,
            'status' => $status,
            'registration_date' => $registrationDate ?? new DateTime(),
        ];

        $registration = $registrationsTable->newEntity($data);

        if (! $registrationsTable->save($registration)) {
            throw new \RuntimeException('Failed to create registration');
        }

        return $registration;
    }

    public function approveRegistration(int $id): object
    {
        $registrationsTable = $this->fetchTable('Registrations');

        $registration = $registrationsTable->get(
            $id,
            contain: ['Leagues', 'Users'],
        );

        $registration->status = 'approved';
        $registration->approved_date = new DateTime();

        if (! $registrationsTable->save($registration)) {
            throw new \RuntimeException('Failed to approve registration');
        }

        // Note: enrolled_players is now a virtual field calculated from approved registrations
        // No need to manually increment the count

        return $registration;
    }

    public function rejectRegistration(int $id): object
    {
        $registrationsTable = $this->fetchTable('Registrations');

        $registration = $registrationsTable->get(
            $id,
            contain: ['Leagues', 'Users'],
        );

        $registration->status = 'rejected';

        if (! $registrationsTable->save($registration)) {
            throw new \RuntimeException('Failed to reject registration');
        }

        // Note: enrolled_players virtual field will automatically update when re-fetched

        return $registration;
    }

    public function deleteRegistration(int $id): bool
    {
        $registrationsTable = $this->fetchTable('Registrations');

        $registration = $registrationsTable->get($id);

        if (! $registrationsTable->delete($registration)) {
            throw new \RuntimeException('Failed to delete registration');
        }

        return true;
    }

    public function moveRegistrations(array $registrationIds, int $targetLeagueId): array
    {
        $registrationsTable = $this->fetchTable('Registrations');
        $leaguesTable = $this->fetchTable('Leagues');

        // Validate target league exists and is not in the past
        $targetLeague = $leaguesTable->get($targetLeagueId);
        $today = new DateTime('today');

        if ($targetLeague->start_date < $today) {
            throw new \RuntimeException('Cannot move registrations to a league that has already started');
        }

        // Fetch all registrations to move (without associations to avoid virtual field issues)
        $registrations = $registrationsTable->find()
            ->where(['id IN' => $registrationIds])
            ->toArray();

        if (count($registrations) !== count($registrationIds)) {
            throw new \RuntimeException('One or more registrations not found');
        }

        // Update each registration's league_id (preserving status)
        foreach ($registrations as $registration) {
            $registration->league_id = $targetLeagueId;

            if (! $registrationsTable->save($registration)) {
                throw new \RuntimeException("Failed to move registration {$registration->id}");
            }
        }

        // Return simple success data (frontend just needs to know which IDs were moved)
        return collection($registrationIds)
            ->map(fn($id) => ['id' => $id])
            ->toArray();
    }
}
