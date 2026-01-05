<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates move registrations request
 */
class MoveRegistrationsRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('registration_ids', 'create', 'Registration IDs are required')
            ->add('registration_ids', 'isArray', [
                'rule' => function ($value) {
                    return is_array($value);
                },
                'message' => 'Registration IDs must be an array',
            ])
            ->notEmptyArray('registration_ids', 'Registration IDs array cannot be empty');

        $validator
            ->requirePresence('target_league_id', 'create', 'Target league ID is required')
            ->integer('target_league_id', 'Target league ID must be an integer')
            ->greaterThan('target_league_id', 0, 'Target league ID must be a positive integer');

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
            'registration_ids' => $data['registration_ids'],
            'target_league_id' => (int) $data['target_league_id'],
        ];
    }
}
