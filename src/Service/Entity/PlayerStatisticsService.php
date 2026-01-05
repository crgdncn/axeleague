<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class PlayerStatisticsService
{
    use LocatorAwareTrait;

    public function getPlayerStatistics(
        int $playerId,
        ?int $leagueId,
        object $user,
    ): array {
        // Non-admins can only view their own stats
        if ($user->role !== 'admin' && $user->id != $playerId) {
            throw new \RuntimeException('Forbidden');
        }

        $statsTable = $this->fetchTable('PlayerStatistics');
        $query = $statsTable->find()
            ->where(['user_id' => $playerId]);

        if ($leagueId) {
            $query->where(['league_id' => $leagueId]);
        }

        return $query->toArray();
    }
}
