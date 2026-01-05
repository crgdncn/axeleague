<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class ArenaService
{
    use LocatorAwareTrait;

    public function getArenas(): array
    {
        $arenasTable = $this->fetchTable('Arenas');

        return $arenasTable->find()
            ->where(['is_active' => true])
            ->orderBy(['name' => 'ASC'])
            ->toArray();
    }

    public function getArena(int $id): object
    {
        return $this->fetchTable('Arenas')->get($id);
    }
}
