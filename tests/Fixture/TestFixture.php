<?php

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture as CakeTestFixture;

class TestFixture extends CakeTestFixture
{
    protected bool $strictFields = true;
    public function init(): void
    {
        parent::init();
    }
}
