<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Registration;
use Cake\TestSuite\TestCase;

class RegistrationTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $registration = new Registration([
            'user_id' => 1,
            'league_id' => 1,
            'status' => 'pending',
            'amount' => 50.00,
        ]);

        $this->assertEquals(1, $registration->user_id);
        $this->assertEquals(1, $registration->league_id);
        $this->assertEquals('pending', $registration->status);
        $this->assertEquals(50.00, $registration->amount);
    }

}
