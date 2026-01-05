<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\User;
use Cake\TestSuite\TestCase;

class UserTest extends TestCase
{
    public function testPasswordIsHidden(): void
    {
        $user = new User([
            'email' => 'test@example.com',
            'password' => 'secret123',
            'name' => 'Test User',
            'role' => 'player',
        ]);

        $array = $user->toArray();
        $this->assertArrayNotHasKey('password', $array);
    }

    public function testPasswordIsHashedOnSet(): void
    {
        $user = new User();
        $user->password = 'mypassword';

        $this->assertNotEquals('mypassword', $user->password);
        $this->assertTrue(password_verify('mypassword', $user->password));
    }

    public function testPasswordNotHashedWhenEmpty(): void
    {
        $user = new User();
        $user->password = '';

        $this->assertNull($user->password);
    }

    public function testAccessibleFields(): void
    {
        $user = new User([
            'email' => 'test@example.com',
            'password' => 'secret123',
            'name' => 'Test User',
            'role' => 'player',
            'is_active' => true,
        ]);

        $this->assertEquals('test@example.com', $user->email);
        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('player', $user->role);
        $this->assertTrue($user->is_active);
    }

}
