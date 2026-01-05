<?php

namespace App\Service;

use App\Model\Entity\User;
use App\Model\Enum\UserRole;
use App\Service\Entity\EmailVerificationService;
use App\Service\Interface\AuthTokenInterface;
use Cake\ORM\Locator\LocatorAwareTrait;

class ApiAuthService
{
    use LocatorAwareTrait;

    public function __construct(
        private readonly AuthTokenInterface $tokenService,
    ) {}

    public function authenticate(string $email, string $password): array
    {
        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->find()
            ->where(['email' => $email, 'is_active' => true])
            ->first();

        if (! $user) {
            throw new \RuntimeException('Invalid credentials', 422);
        }

        if (! password_verify($password, $user->password)) {
            throw new \RuntimeException('Invalid credentials', 422);
        }

        return [
            'token' => $this->tokenService->generateToken($user),
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role,
                'email_verified' => $user->email_verified,
                'must_change_password' => $user->must_change_password,
            ],
        ];
    }

    // should use a DTO
    public function registerUser(
        string $email,
        string $password,
        string $name,
        string $role = UserRole::PLAYER->value,
        bool $is_active = true,
    ): array {
        // check if user already exists
        $usersTable = $this->fetchTable('Users');
        $existingUser = $usersTable->find()
            ->where(['email' => $email])
            ->first();

        if ($existingUser) {
            throw new \RuntimeException('User already exists', 400);
        }

        // New users start unverified
        $data['email'] = $email;
        $data['password'] = $password;
        $data['name'] = $name;
        $data['role'] = $role;
        $data['is_active'] = $is_active;
        $data['email_verified'] = false;
        $data['must_change_password'] = false;

        /**
         * @var User $user
         */
        $user = $usersTable->newEntity($data);

        if ($usersTable->save($user)) {
            // Send verification email
            $emailService = new EmailVerificationService();
            $emailService->sendVerificationEmail($user);

            return $this->tokenizeUser($user);
        }

        throw new \RuntimeException('Failed to register user');
    }

    public function tokenizeUser(User $user): array
    {
        return [
            'token' => $this->tokenService->generateToken($user),
            'user' => $this->userData($user),
        ];
    }

    public function userData(\stdClass|User $user): array
    {
        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->get($user->id);

        return [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'email_verified' => $user->email_verified,
            'must_change_password' => $user->must_change_password,
        ];
    }
}
