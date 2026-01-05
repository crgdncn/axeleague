<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class RoundService
{
    use LocatorAwareTrait;

    public function getRoundVersion(int $roundId): int
    {
        $roundsTable = $this->fetchTable('Rounds');
        $round = $roundsTable->get($roundId);

        return $round->current_version;
    }

    public function getRoundChanges(int $roundId, int $sinceVersion): array
    {
        $roundsTable = $this->fetchTable('Rounds');
        $round = $roundsTable->get(
            $roundId,
            contain: [
                'Matches.Leagues.Rulesets',
                'Throws' => ['sort' => ['Throws.throw_number' => 'ASC']],
            ],
        );

        // Get changes since version
        $roundVersionsTable = $this->fetchTable('RoundVersions');
        $changes = $roundVersionsTable->find()
            ->where([
                'round_id' => $roundId,
                'version >' => $sinceVersion,
            ])
            ->orderBy(['version' => 'ASC'])
            ->toArray();

        return [
            'has_changes' => ! empty($changes),
            'current_version' => $round->current_version,
            'round' => $round,
            'changes' => $changes,
        ];
    }
}
