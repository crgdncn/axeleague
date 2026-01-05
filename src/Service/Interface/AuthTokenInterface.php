<?php

namespace App\Service\Interface;

use App\Model\Entity\User;

interface AuthTokenInterface
{
    public function generateToken(User $user): string;
}
