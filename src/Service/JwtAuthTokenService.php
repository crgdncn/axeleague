<?php

namespace App\Service;

use App\Model\Entity\User;
use App\Service\Interface\AuthTokenInterface;
use Cake\Core\Configure;
use Firebase\JWT\JWT;

class JwtAuthTokenService implements AuthTokenInterface
{
    public function generateToken(User $user): string
    {
        $payload = [
            'iss' => 'durham-axe-league',
            'iat' => time(),
            'exp' => time() + Configure::read('Jwt.expiration', 86400),
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ];

        $secret = Configure::read('Jwt.secret');
        $algorithm = Configure::read('Jwt.algorithm', 'HS256');

        return JWT::encode($payload, $secret, $algorithm);
    }
}
