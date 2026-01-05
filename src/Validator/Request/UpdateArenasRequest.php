<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

class UpdateArenasRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('arena_ids', 'create', 'Arena IDs are required')
            ->add('arena_ids', 'isArray', [
                'rule' => function ($value) {
                    return is_array($value);
                },
                'message' => 'Arena IDs must be an array',
            ])
            ->notEmptyArray('arena_ids', 'At least one arena must be selected')
            ->add('arena_ids', 'validIds', [
                'rule' => function ($value) {
                    if (!is_array($value)) {
                        return false;
                    }

                    foreach ($value as $id) {
                        // Check if it's an integer value (not float)
                        if (!is_numeric($id) || $id != (int) $id || (int) $id <= 0) {
                            return false;
                        }
                    }

                    return true;
                },
                'message' => 'All arena IDs must be positive integers',
            ]);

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
            'arena_ids' => array_map(fn($id) => (int) $id, $data['arena_ids']),
        ];
    }
}
