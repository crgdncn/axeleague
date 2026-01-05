<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Arena;
use Cake\TestSuite\TestCase;

class ArenaTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $arena = new Arena([
            'name' => 'Arena 1',
            'location' => 'North Side',
            'is_active' => true,
        ]);

        $this->assertEquals('Arena 1', $arena->name);
        $this->assertEquals('North Side', $arena->location);
        $this->assertTrue($arena->is_active);
    }

}
