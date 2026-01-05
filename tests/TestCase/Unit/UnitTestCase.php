<?php

namespace App\Test\TestCase\Unit;

use Cake\Core\Configure;
use Cake\TestSuite\TestCase as CakeTestCase;

class UnitTestCase extends CakeTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Configure::read('App.encoding')) {
            Configure::write('App.encoding', 'UTF-8');
        }
    }
}
