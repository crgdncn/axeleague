<?php

declare(strict_types=1);

namespace App\Service\Entity;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use Cake\ORM\Locator\LocatorAwareTrait;

class UserService
{
    use LocatorAwareTrait;

    /**
     * Update a user's profile
     *
     * @param int $userId User ID
     * @param string $name User's display name
     * @return array Updated user data
     * @throws \RuntimeException If update fails
     */
    public function updateProfile(int $userId, string $name): array
    {
        /** @var UsersTable $usersTable */
        $usersTable = $this->fetchTable('Users');

        $user = $usersTable->get($userId);

        $user = $usersTable->patchEntity($user, ['name' => $name]);

        if (!$usersTable->save($user)) {
            throw new \RuntimeException('Failed to update profile');
        }

        return [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'email_verified' => $user->email_verified,
            'must_change_password' => $user->must_change_password,
        ];
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $usersTable = $this->fetchTable('Users');
        /**
         * @var User $user
         */
        $user = $usersTable->get($userId);

        // Verify current password
        if (!password_verify($currentPassword, $user->password)) {
            throw new \RuntimeException('Current password is incorrect', 401);
        }

        // Update password
        $user->password = $newPassword; // Will be hashed by entity
        $user->must_change_password = false; // Clear the flag

        if (!$usersTable->save($user)) {
            throw new \RuntimeException('Failed to update password', 400);
        }
    }
}
