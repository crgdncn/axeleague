<?php

declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * DefaultArena seed.
 *
 * Creates 8 arenas for Durham location, each with 2 lanes (16 total lanes).
 * Arenas are the physical locations, lanes are the individual throwing stations.
 */
class DefaultArenaSeed extends BaseSeed
{
    /**
     * Run Method.
     *
     * Seeds the database with default arenas and their associated lanes.
     * Each arena has exactly 2 lanes.
     *
     * More information on writing seeds is available here:
     * https://book.cakephp.org/migrations/4/en/seeding.html
     *
     * @return void
     */
    public function run(): void
    {
        $arenas = [];
        $lanes = [];

        $numArenas = 8;

        // Create arenas
        for ($i = 1; $i <= $numArenas; $i++) {
            $arenas[] = [
                'id' => $i,
                'name' => "Arena $i",
                'location' => 'Durham',
                'is_active' => true,
            ];
        }

        // Insert arenas first
        $arenasTable = $this->table('arenas');
        $arenasTable->insert($arenas)->save();

        // Create 2 lanes for each arena
        $laneId = 1;
        for ($arenaNum = 1; $arenaNum <= $numArenas; $arenaNum++) {
            for ($laneNum = 1; $laneNum <= 2; $laneNum++) {
                $lanes[] = [
                    'id' => $laneId,
                    'arena_id' => $arenaNum,
                    'lane_number' => $laneNum,
                    'name' => "Arena $arenaNum - Lane $laneNum",
                    'is_active' => true,
                ];
                $laneId++;
            }
        }

        // Insert lanes
        $lanesTable = $this->table('lanes');
        $lanesTable->insert($lanes)->save();
    }
}
