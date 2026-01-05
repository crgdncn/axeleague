<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates match reset requests
 */
class ResetMatchRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->allowEmptyString('clear_rounds')
            ->boolean('clear_rounds', 'Clear rounds must be a boolean value');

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
            'clear_rounds' => isset($data['clear_rounds']) && $data['clear_rounds'] !== '' ? filter_var($data['clear_rounds'], FILTER_VALIDATE_BOOLEAN) : false,
        ];
    }
}
