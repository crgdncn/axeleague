<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class WeekService
{
    use LocatorAwareTrait;

    public function getWeeksByLeague(int $leagueId): array
    {
        $weeksTable = $this->fetchTable('Weeks');

        return $weeksTable->find()
            ->where(['league_id' => $leagueId])
            ->contain(['Matches.Player1', 'Matches.Player2'])
            ->orderBy(['week_number' => 'ASC'])
            ->toArray();
    }
}
