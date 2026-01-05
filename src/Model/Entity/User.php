<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class User extends Entity
{
    protected array $_accessible = [
        'email' => true,
        'password' => true,
        'name' => true,
        'role' => true,
        'is_active' => true,
        'email_verified' => true,
        'email_verified_at' => true,
        'verification_token' => true,
        'verification_token_expires_at' => true,
        'pending_email' => true,
        'must_change_password' => true,
        'created' => true,
        'modified' => true,
    ];

    protected array $_hidden = [
        'password',
    ];

    protected function _setPassword(string $password): ?string
    {
        if (strlen($password) > 0) {
            return password_hash($password, PASSWORD_DEFAULT);
        }

        return null;
    }
}
