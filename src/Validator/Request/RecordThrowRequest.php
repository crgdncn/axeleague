<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates record throw requests
 */
class RecordThrowRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('player_id', 'create', 'Player ID is required')
            ->integer('player_id', 'Player ID must be an integer')
            ->greaterThan('player_id', 0, 'Player ID must be a positive integer');

        $validator
            ->requirePresence('target_zone', 'create', 'Target zone is required')
            ->notEmptyString('target_zone', 'Target zone cannot be empty')
            ->inList('target_zone', [
                'miss',
                'outer',
                'middle',
                'bullseye',
                'black_red_line',
                'red_blue_line',
                'clutch_outer',
                'clutch_inner',
                'drop',
                'fault',
            ], 'Invalid target zone');

        $validator
            ->requirePresence('is_clutch_attempt', 'create', 'Clutch attempt flag is required')
            ->boolean('is_clutch_attempt', 'Clutch attempt must be true or false');

        $validator
            ->requirePresence('round_number', 'create', 'Round number is required')
            ->integer('round_number', 'Round number must be an integer')
            ->greaterThan('round_number', 0, 'Round number must be a positive integer');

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
            'player_id' => (int) $data['player_id'],
            'target_zone' => (string) $data['target_zone'],
            'is_clutch_attempt' => isset($data['is_clutch_attempt']) && $data['is_clutch_attempt'] !== '' ? filter_var($data['is_clutch_attempt'], FILTER_VALIDATE_BOOLEAN) : false,
            'round_number' => isset($data['round_number']) && $data['round_number'] !== '' ? (int) $data['round_number'] : 1,
        ];
    }
}
