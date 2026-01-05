<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates axe name update requests
 */
class UpdateAxeNameRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('axe_name', 'create', 'Axe name is required')
            ->notEmptyString('axe_name', 'Axe name cannot be empty')
            ->minLength('axe_name', 2, 'Axe name must be at least 2 characters')
            ->maxLength('axe_name', 100, 'Axe name cannot exceed 100 characters');

        return $validator;
    }
}
