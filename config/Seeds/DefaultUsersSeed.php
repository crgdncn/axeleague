<?php

declare(strict_types=1);

use App\Model\Enum\UserRole;
use Migrations\BaseSeed as AbstractSeed;

/**
 * DefaultUsers seed.
 *
 * Seeds the database with default users for development and testing:
 * 1. Admin user with admin role
 * 2. League runner user with league_runner role
 *
 * Default password for both users: "ChangeMe123!"
 * IMPORTANT: These passwords should be changed immediately in production.
 */
class DefaultUsersSeed extends AbstractSeed
{
    /**
     * Run Method.
     */
    public function run(): void
    {
        $table = $this->table('users');

        // Delete existing default users if they exist (to make this idempotent)
        $this->execute("DELETE FROM users WHERE email IN ('admin@durhamaxe.com', 'league.runner@durhamaxe.com')");

        // Insert the seed data
        $table->insert($this->getData())->save();
    }

    private function getData()
    {
        // Hash the default password using PHP's password_hash (same as CakePHP's DefaultPasswordHasher)
        $defaultPassword = password_hash('secret123', PASSWORD_DEFAULT);
        $now = date('Y-m-d H:i:s');

        return [
            [
                'email' => 'admin@durhamaxe.com',
                'password' => $defaultPassword,
                'name' => 'System Administrator',
                'role' => UserRole::ADMIN->value,
                'is_active' => true,
                'created' => $now,
                'modified' => $now,
            ],
            [
                'email' => 'league.runner@durhamaxe.com',
                'password' => $defaultPassword,
                'name' => 'League Runner',
                'role' => UserRole::LEAGUE_RUNNER->value,
                'is_active' => true,
                'created' => $now,
                'modified' => $now,
            ],
        ];
    }
}
