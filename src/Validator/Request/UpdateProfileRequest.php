<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates user profile update requests
 */
class UpdateProfileRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('name', 'Name cannot be empty')
            ->minLength('name', 2, 'Name must be at least 2 characters')
            ->maxLength('name', 100, 'Name cannot exceed 100 characters')
            ->allowEmptyString('name');

        return $validator;
    }
}
