<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class StandingsService
{
    use LocatorAwareTrait;

    /**
     * Get league standings ordered by wins with tiebreakers
     *
     * @param int $leagueId The league ID
     * @param PlayerAxeNameService|null $axeNameService Optional service for adding display names
     * @return array Array of player statistics ordered by standing
     */
    public function getLeagueStandings(int $leagueId, ?PlayerAxeNameService $axeNameService = null): array
    {
        $statsTable = $this->fetchTable('PlayerStatistics');

        $standings = $statsTable->find()
            ->where(['league_id' => $leagueId])
            ->contain(['Users'])
            ->orderBy([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ])
            ->toArray();

        // Add position numbers and display names
        $position = 1;
        foreach ($standings as $standing) {
            $standing->position = $position++;

            // Add display name if service provided
            if ($axeNameService && $standing->user) {
                $standing->user->display_name = $axeNameService->getDisplayName(
                    $standing->user_id,
                    $leagueId,
                );
            }
        }

        return $standings;
    }

    /**
     * Get top N participants for a tournament
     *
     * @param int $leagueId The league ID
     * @param int $count Number of participants to select
     * @param array $excludeUserIds User IDs to exclude (e.g., absent players)
     * @return array Array of player statistics for top participants
     */
    public function getTopParticipants(int $leagueId, int $count, array $excludeUserIds = []): array
    {
        $statsTable = $this->fetchTable('PlayerStatistics');

        $query = $statsTable->find()
            ->where(['league_id' => $leagueId])
            ->contain(['Users'])
            ->orderBy([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ]);

        if (! empty($excludeUserIds)) {
            $query->where(['user_id NOT IN' => $excludeUserIds]);
        }

        $participants = $query
            ->limit($count)
            ->toArray();

        // Add seed positions
        $seed = 1;
        foreach ($participants as $participant) {
            $participant->seed_position = $seed++;
        }

        return $participants;
    }

    /**
     * Get a player's standing position in a league
     *
     * @param int $leagueId The league ID
     * @param int $userId The user ID
     * @return int|null The player's position or null if not found
     */
    public function getPlayerPosition(int $leagueId, int $userId): ?int
    {
        $standings = $this->getLeagueStandings($leagueId);

        foreach ($standings as $standing) {
            if ($standing->user_id === $userId) {
                return $standing->position;
            }
        }

        return null;
    }

    /**
     * Check if a league has sufficient participants for a tournament
     *
     * @param int $leagueId The league ID
     * @param int $minParticipants Minimum number of participants required
     * @return bool True if league has enough participants
     */
    public function hasMinimumParticipants(int $leagueId, int $minParticipants): bool
    {
        $statsTable = $this->fetchTable('PlayerStatistics');

        $count = $statsTable->find()
            ->where(['league_id' => $leagueId])
            ->count();

        return $count >= $minParticipants;
    }
}
