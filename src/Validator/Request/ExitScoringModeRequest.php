<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates exit scoring mode requests
 */
class ExitScoringModeRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('password', 'create', 'Password is required')
            ->notEmptyString('password', 'Password cannot be empty');

        return $validator;
    }
}
