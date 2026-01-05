<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class LaneService
{
    use LocatorAwareTrait;

    /**
     * Get all lanes with their arenas
     *
     * @return array<object>
     */
    public function getLanes(): array
    {
        return $this->fetchTable('Lanes')
            ->find()
            ->contain(['Arenas'])
            ->where(['Lanes.is_active' => true])
            ->orderBy(['Arenas.name' => 'ASC', 'Lanes.lane_number' => 'ASC'])
            ->all()
            ->toArray();
    }

    /**
     * Get a specific lane by ID
     *
     * @param int $id Lane ID
     * @return object
     */
    public function getLane(int $id): object
    {
        return $this->fetchTable('Lanes')->get(
            $id,
            contain: ['Arenas'],
        );
    }

    /**
     * Get lanes for a specific arena
     *
     * @param int $arenaId Arena ID
     * @return array<object>
     */
    public function getLanesByArena(int $arenaId): array
    {
        return $this->fetchTable('Lanes')
            ->find()
            ->where([
                'Lanes.arena_id' => $arenaId,
                'Lanes.is_active' => true,
            ])
            ->orderBy(['Lanes.lane_number' => 'ASC'])
            ->all()
            ->toArray();
    }
}
