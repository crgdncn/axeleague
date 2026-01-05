<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates tournament creation requests
 */
class CreateTournamentRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->integer('max_participants', 'Max participants must be an integer')
            ->greaterThan('max_participants', 1, 'Max participants must be at least 2')
            ->allowEmptyString('max_participants');

        return $validator;
    }

    /**
     * Transform validated data to correct types
     *
     * @param array $data Validated data
     * @return array Transformed data with correct types
     */
    protected function transform(array $data): array
    {
        return [
            'max_participants' => isset($data['max_participants']) && $data['max_participants'] !== '' ? (int) $data['max_participants'] : 16,
        ];
    }
}
