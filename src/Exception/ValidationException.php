<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Exception thrown when request validation fails
 *
 * Contains detailed validation errors that can be returned to the client
 */
class ValidationException extends RuntimeException
{
    private array $errors;

    /**
     * @param array $errors Validation errors from CakePHP Validator
     */
    public function __construct(array $errors)
    {
        $this->errors = $errors;

        // Use first error as the exception message
        $firstError = $this->getFirstError();
        parent::__construct($firstError);
    }

    /**
     * Get all validation errors
     *
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get the first error message for use as main exception message
     *
     * @return string
     */
    private function getFirstError(): string
    {
        if (empty($this->errors)) {
            return 'Validation failed';
        }

        $firstField = array_key_first($this->errors);
        $firstFieldErrors = $this->errors[$firstField];

        if (is_array($firstFieldErrors)) {
            return collection($firstFieldErrors)->values()->first();
        }

        return $firstFieldErrors;
    }
}
