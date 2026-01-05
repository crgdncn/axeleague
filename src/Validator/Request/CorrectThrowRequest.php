<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates throw correction requests
 */
class CorrectThrowRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence(
                'target_zone',
                'create',
                'Target zone is required',
            )
            ->notEmptyString(
                'target_zone',
                'Target zone cannot be empty',
            )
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
            ->requirePresence(
                'is_clutch_attempt',
                'create',
                'Clutch attempt flag is required',
            )->boolean(
                'is_clutch_attempt',
                'Clutch attempt must be true or false',
            );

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
            'target_zone' => (string) $data['target_zone'],
            'is_clutch_attempt' => isset($data['is_clutch_attempt']) && $data['is_clutch_attempt'] !== '' ? filter_var($data['is_clutch_attempt'], FILTER_VALIDATE_BOOLEAN) : false,
        ];
    }
}
