<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\RoundVersion;
use Cake\TestSuite\TestCase;

class RoundVersionTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $roundVersion = new RoundVersion([
            'round_id' => 1,
            'version' => 1,
            'change_type' => 'score_update',
        ]);

        $this->assertEquals(1, $roundVersion->round_id);
        $this->assertEquals(1, $roundVersion->version);
        $this->assertEquals('score_update', $roundVersion->change_type);
    }

}
