<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Table;

use App\Model\Table\ScoringDevicesTable;
use Cake\TestSuite\TestCase;

class ScoringDevicesTableTest extends TestCase
{
    private ScoringDevicesTable $table;

    public function setUp(): void
    {
        parent::setUp();
        $this->table = new ScoringDevicesTable();
    }

    public function tearDown(): void
    {
        unset($this->table);
        parent::tearDown();
    }

    public function testInitialize(): void
    {
        $this->assertEquals('scoring_devices', $this->table->getTable());
        $this->assertEquals('device_name', $this->table->getDisplayField());
        $this->assertEquals('id', $this->table->getPrimaryKey());
        $this->assertTrue($this->table->hasBehavior('Timestamp'));
    }

    public function testValidationSuccessWithAllFields(): void
    {
        $data = [
            'device_name' => 'Device 1',
            'device_token' => 'token123',
            'lane_id' => 1,
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationSuccessWithMinimalFields(): void
    {
        $data = [
            'device_name' => 'Device 1',
            'device_token' => 'token123',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertEmpty($entity->getErrors());
    }

    public function testValidationFailsWithoutDeviceName(): void
    {
        $data = [
            'device_token' => 'token123',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('device_name', $entity->getErrors());
    }

    public function testValidationFailsWithoutDeviceToken(): void
    {
        $data = [
            'device_name' => 'Device 1',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('device_token', $entity->getErrors());
    }

    public function testValidationFailsWithDeviceNameTooLong(): void
    {
        $data = [
            'device_name' => str_repeat('a', 256),
            'device_token' => 'token123',
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('device_name', $entity->getErrors());
    }

    public function testValidationFailsWithDeviceTokenTooLong(): void
    {
        $data = [
            'device_name' => 'Device 1',
            'device_token' => str_repeat('a', 256),
        ];

        $entity = $this->table->newEntity($data);
        $this->assertArrayHasKey('device_token', $entity->getErrors());
    }

    public function testAssociations(): void
    {
        $this->assertTrue($this->table->hasAssociation('Lanes'));
    }
}
