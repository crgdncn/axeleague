<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates user registration requests
 */
class RegisterRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->email('email', false, 'Please provide a valid email address')
            ->requirePresence('email', 'create', 'Email is required')
            ->notEmptyString('email', 'Email cannot be empty')
            ->maxLength('email', 255, 'Email cannot exceed 255 characters');

        $validator
            ->requirePresence('password', 'create', 'Password is required')
            ->notEmptyString('password', 'Password cannot be empty')
            ->minLength('password', 8, 'Password must be at least 8 characters')
            ->maxLength('password', 255, 'Password cannot exceed 255 characters');

        $validator
            ->notEmptyString('name', 'Name cannot be empty')
            ->minLength('name', 2, 'Name must be at least 2 characters')
            ->maxLength('name', 100, 'Name cannot exceed 100 characters')
            ->allowEmptyString('name');

        return $validator;
    }
}
