<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class PlayerAxeNameService
{
    use LocatorAwareTrait;

    /**
     * Get current axe name for user
     */
    public function getCurrentAxeName(int $userId): ?string
    {
        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        $record = $axeNamesTable->find()
            ->where([
                'user_id' => $userId,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->first();

        return $record?->axe_name;
    }

    /**
     * Update user's current axe name
     */
    public function updateCurrentAxeName(int $userId, string $axeName): object
    {
        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        $existing = $axeNamesTable->find()
            ->where([
                'user_id' => $userId,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->first();

        if ($existing) {
            $existing->axe_name = $axeName;
            $record = $existing;
        } else {
            $record = $axeNamesTable->newEntity([
                'user_id' => $userId,
                'axe_name' => $axeName,
                'is_current' => true,
                'league_id' => null,
                'tournament_id' => null,
            ]);
        }

        if (! $axeNamesTable->save($record)) {
            throw new \RuntimeException('Failed to save axe name');
        }

        return $record;
    }

    /**
     * Get display name with full resolution logic
     *
     * Priority: Tournament > League > Current > Real Name > Email
     */
    public function getDisplayName(
        int $userId,
        ?int $leagueId = null,
        ?int $tournamentId = null,
    ): string {
        // Tournament-specific locked name (highest priority)
        if ($tournamentId) {
            $tournamentName = $this->getLockedTournamentName($userId, $tournamentId);
            if ($tournamentName) {
                return $tournamentName;
            }
        }

        // League-specific snapshot
        if ($leagueId) {
            $leagueName = $this->getLeagueSnapshot($userId, $leagueId);
            if ($leagueName) {
                return $leagueName;
            }
        }

        // Current/global axe name
        $currentName = $this->getCurrentAxeName($userId);
        if ($currentName) {
            return $currentName;
        }

        // Fallback to formatted real name or email
        return $this->getUserFallbackName($userId);
    }

    /**
     * Snapshot league name when league completes
     */
    public function snapshotLeagueName(int $userId, int $leagueId): void
    {
        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        // Check if snapshot already exists
        $existing = $axeNamesTable->find()
            ->where([
                'user_id' => $userId,
                'league_id' => $leagueId,
            ])
            ->first();

        if ($existing) {
            return; // Already snapshotted
        }

        // Get current axe name to snapshot
        $currentName = $this->getCurrentAxeName($userId);
        if (! $currentName) {
            return; // No current name to snapshot
        }

        // Create snapshot
        $snapshot = $axeNamesTable->newEntity([
            'user_id' => $userId,
            'axe_name' => $currentName,
            'league_id' => $leagueId,
            'is_current' => false,
            'is_locked' => false,
        ]);

        if (! $axeNamesTable->save($snapshot)) {
            throw new \RuntimeException('Failed to create league name snapshot');
        }
    }

    /**
     * Lock tournament names when bracket is generated
     */
    public function lockTournamentNames(int $tournamentId): void
    {
        $axeNamesTable = $this->fetchTable('PlayerAxeNames');
        $participantsTable = $this->fetchTable('TournamentParticipants');

        // Get all participants
        $participants = $participantsTable->find()
            ->where(['tournament_id' => $tournamentId])
            ->all();

        foreach ($participants as $participant) {
            // Check if already locked
            $existing = $axeNamesTable->find()
                ->where([
                    'user_id' => $participant->user_id,
                    'tournament_id' => $tournamentId,
                ])
                ->first();

            if ($existing) {
                continue; // Already locked
            }

            // Get current name to lock
            $currentName = $this->getCurrentAxeName($participant->user_id);
            if (! $currentName) {
                continue; // No name to lock
            }

            // Create locked snapshot
            $snapshot = $axeNamesTable->newEntity([
                'user_id' => $participant->user_id,
                'axe_name' => $currentName,
                'tournament_id' => $tournamentId,
                'is_current' => false,
                'is_locked' => true,
                'locked_at' => new DateTime(),
            ]);

            if (! $axeNamesTable->save($snapshot)) {
                throw new \RuntimeException('Failed to lock tournament name');
            }
        }
    }

    /**
     * Get locked tournament name
     */
    protected function getLockedTournamentName(int $userId, int $tournamentId): ?string
    {
        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        $record = $axeNamesTable->find()
            ->where([
                'user_id' => $userId,
                'tournament_id' => $tournamentId,
                'is_locked' => true,
            ])
            ->first();

        return $record?->axe_name;
    }

    /**
     * Get league snapshot
     */
    protected function getLeagueSnapshot(int $userId, int $leagueId): ?string
    {
        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        $record = $axeNamesTable->find()
            ->where([
                'user_id' => $userId,
                'league_id' => $leagueId,
            ])
            ->first();

        return $record?->axe_name;
    }

    /**
     * Format "FirstName LastInitial." or return email
     */
    protected function getUserFallbackName(int $userId): string
    {
        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->get($userId);

        if ($user->name) {
            return $this->formatNameWithInitial($user->name);
        }

        return $user->email;
    }

    /**
     * Format full name as "FirstName LastInitial."
     */
    protected function formatNameWithInitial(string $fullName): string
    {
        $parts = explode(' ', trim($fullName), 2);

        if (count($parts) > 1) {
            $firstName = $parts[0];
            $lastInitial = substr($parts[1], 0, 1);

            return "{$firstName} {$lastInitial}.";
        }

        return $fullName;
    }
}
