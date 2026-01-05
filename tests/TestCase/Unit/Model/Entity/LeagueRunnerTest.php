<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\LeagueRunner;
use Cake\TestSuite\TestCase;

class LeagueRunnerTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $leagueRunner = new LeagueRunner([
            'user_id' => 1,
            'league_id' => 1,
        ]);

        $this->assertEquals(1, $leagueRunner->user_id);
        $this->assertEquals(1, $leagueRunner->league_id);
    }

}
