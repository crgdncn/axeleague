<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\ScoringDevice;
use Cake\TestSuite\TestCase;

class ScoringDeviceTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $device = new ScoringDevice([
            'device_name' => 'Device 1',
            'device_token' => 'secret-token',
            'lane_id' => 1,
            'is_active' => true,
            'is_in_scoring_mode' => false,
        ]);

        $this->assertEquals('Device 1', $device->device_name);
        $this->assertEquals('secret-token', $device->device_token);
        $this->assertEquals(1, $device->lane_id);
        $this->assertTrue($device->is_active);
        $this->assertFalse($device->is_in_scoring_mode);
    }

    public function testDeviceTokenIsHidden(): void
    {
        $device = new ScoringDevice([
            'device_name' => 'Device 1',
            'device_token' => 'secret-token',
            'lane_id' => 1,
        ]);

        $array = $device->toArray();
        $this->assertArrayNotHasKey('device_token', $array);
    }

}
