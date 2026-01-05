<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates login requests
 */
class LoginRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->email('email', false, 'Please provide a valid email address')
            ->requirePresence('email', 'create', 'Email is required')
            ->notEmptyString('email', 'Email cannot be empty');

        $validator
            ->requirePresence('password', 'create', 'Password is required')
            ->notEmptyString('password', 'Password cannot be empty');

        return $validator;
    }
}
