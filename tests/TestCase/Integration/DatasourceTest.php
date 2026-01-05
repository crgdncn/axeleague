<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration;

use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\TestCase;

class DatasourceTest extends TestCase
{
    public function testTestDatasourceExists(): void
    {
        $config = ConnectionManager::getConfig('test');
        $this->assertNotEmpty($config, "The 'test' datasource configuration should not be empty.");
    }

    public function testTestConnectionCanBeEstablished(): void
    {
        $connection = ConnectionManager::get('test');
        $this->assertNotNull($connection->getDriver(), "Should be able to get driver from 'test' datasource.");
    }
}
