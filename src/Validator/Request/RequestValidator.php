<?php

declare(strict_types=1);

namespace App\Validator\Request;

use App\Exception\ValidationException;
use Cake\Validation\Validator;

/**
 * Base class for request validators
 *
 * Provides validation and sanitization for incoming request data
 */
abstract class RequestValidator
{
    /**
     * Define validation rules for the request
     *
     * @param Validator $validator CakePHP validator instance
     * @return Validator
     */
    abstract protected function validationRules(Validator $validator): Validator;

    /**
     * Validate and sanitize request data
     *
     * @param array $data Request data to validate
     * @return array Validated, sanitized, and type-converted data
     * @throws ValidationException When validation fails
     */
    public function validate(array $data): array
    {
        // Sanitize first, then validate clean data
        $sanitized = $this->sanitize($data);

        $validator = new Validator();
        $this->validationRules($validator);

        $errors = $validator->validate($sanitized);

        if (! empty($errors)) {
            throw new ValidationException($errors);
        }

        // Transform validated data to correct types
        return $this->transform($sanitized);
    }

    /**
     * Transform validated data to correct types
     *
     * Override this method in child classes to define type conversions
     *
     * @param array $data Validated data
     * @return array Transformed data with correct types
     */
    protected function transform(array $data): array
    {
        // Default implementation - no transformation
        // Child classes should override this to convert types
        return $data;
    }

    /**
     * Sanitize validated data
     *
     * Trims string values and performs basic cleanup
     *
     * @param array $data Data to sanitize
     * @return array Sanitized data
     */
    protected function sanitize(array $data): array
    {
        return collection($data)->walk(function (&$value) {
            if (is_string($value)) {
                $value = trim($value);
            }
        }, true)->toArray();
    }
}
