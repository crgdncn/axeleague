<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PlayerAxeName extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'axe_name' => true,
        'league_id' => true,
        'tournament_id' => true,
        'is_current' => true,
        'is_locked' => false,  // Cannot be set directly via mass assignment
        'locked_at' => false,
        'created' => true,
        'modified' => true,
        'user' => true,
        'league' => true,
        'tournament' => true,
    ];
}
