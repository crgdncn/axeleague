<?php

declare(strict_types=1);

namespace App\Test\Fixture;

class UsersFixture extends TestFixture
{
    public function init(): void
    {
        $this->records = [
            [
                'email' => 'admin@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Admin User',
                'role' => 'admin',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'runner@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'League Runner',
                'role' => 'league_runner',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player2@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 2',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player3@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 3',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player4@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 4',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player5@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 5',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player6@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 6',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player7@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 7',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player8@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 8',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player9@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 9',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player10@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 10',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player11@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 11',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'email' => 'player12@example.com',
                'password' => password_hash('password', PASSWORD_DEFAULT),
                'name' => 'Test Player 12',
                'role' => 'player',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
        ];

        parent::init();
    }
}
