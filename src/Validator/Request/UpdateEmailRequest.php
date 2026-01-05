<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates email update requests
 */
class UpdateEmailRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->email('email', false, 'Please provide a valid email address')
            ->requirePresence('email', 'create', 'Email is required')
            ->notEmptyString('email', 'Email cannot be empty')
            ->maxLength('email', 255, 'Email cannot exceed 255 characters');

        return $validator;
    }
}
