<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class RoundVersion extends Entity
{
    protected array $_accessible = [
        'round_id' => true,
        'version' => true,
        'updated_at' => true,
        'updated_by' => true,
        'change_type' => true,
        'round' => true,
    ];
}
