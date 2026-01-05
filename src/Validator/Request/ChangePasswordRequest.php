<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates password change requests
 */
class ChangePasswordRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('current_password', 'create', 'Current password is required')
            ->notEmptyString('current_password', 'Current password cannot be empty');

        $validator
            ->requirePresence(
                'new_password',
                'create',
                'New password is required',
            )
            ->notEmptyString(
                'new_password',
                'New password cannot be empty',
            )
            ->minLength(
                'new_password',
                8,
                'New password must be at least 8 characters',
            )
            ->maxLength(
                'new_password',
                255,
                'New password cannot exceed 255 characters',
            );

        return $validator;
    }
}
