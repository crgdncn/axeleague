<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Arena extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'location' => true,
        'is_active' => true,
        'created' => true,
        'modified' => true,
    ];
}
