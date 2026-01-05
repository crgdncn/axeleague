# Request Validation Guide

## Overview

This project uses **Request Validator Classes** for validating incoming API requests. This approach provides:

- ✅ Type-safe, validated data
- ✅ Consistent error responses (422 for validation errors)
- ✅ Reusable validation logic
- ✅ Easy unit testing
- ✅ Clean, thin controllers

## Architecture

```
Request → Controller → Validator → Service → Entity Validation → Database
         ↓            ↓           ↓         ↓
    Extract Data   Validate    Business   Data Integrity
                   Format      Logic      Constraints
```

## Files Created

- `src/Exception/ValidationException.php` - Custom exception for validation errors
- `src/Validator/Request/RequestValidator.php` - Base class for all request validators
- `src/Validator/Request/QuickRegisterRequest.php` - Example validator

## How to Create a New Validator

### 1. Create Validator Class

Create a new file in `src/Validator/Request/`:

```php
<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

class YourRequestNameRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        // Email validation
        $validator
            ->email('email', false, 'Please provide a valid email address')
            ->requirePresence('email', 'create', 'Email is required')
            ->notEmptyString('email', 'Email cannot be empty');

        // String validation
        $validator
            ->requirePresence('name', 'create', 'Name is required')
            ->notEmptyString('name', 'Name cannot be empty')
            ->minLength('name', 2, 'Name must be at least 2 characters')
            ->maxLength('name', 100, 'Name cannot exceed 100 characters');

        // Integer validation
        $validator
            ->requirePresence('league_id', 'create', 'League ID is required')
            ->integer('league_id', 'League ID must be an integer')
            ->greaterThan('league_id', 0, 'League ID must be positive');

        // Boolean validation (optional)
        $validator
            ->boolean('is_active', 'Must be true or false')
            ->allowEmptyString('is_active');

        // Date validation
        $validator
            ->date('start_date', ['ymd'], 'Invalid date format')
            ->requirePresence('start_date');

        return $validator;
    }
}
```

### 2. Update Controller

Inject the validator into your controller action:

```php
use App\Exception\ValidationException;
use App\Validator\Request\YourRequestNameRequest;

public function yourAction(
    YourService $service,
    YourRequestNameRequest $validator
): Response {
    try {
        $validated = $validator->validate($this->request->getData());

        $result = $service->doSomething($validated);

        return $this->jsonResponse($result, 200);
    } catch (ValidationException $e) {
        return $this->errorResponse(
            $e->getMessage(),
            422,
            'VALIDATION_ERROR',
            ['errors' => $e->getErrors()]
        );
    } catch (\RuntimeException $e) {
        return $this->errorResponse($e->getMessage(), 400);
    }
}
```

### 3. Create Unit Tests

Create test file in `tests/TestCase/Unit/Validator/Request/`:

```php
<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\YourRequestNameRequest;
use Cake\TestSuite\TestCase;

class YourRequestNameRequestTest extends TestCase
{
    private YourRequestNameRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new YourRequestNameRequest();
    }

    public function testValidateSuccess(): void
    {
        $data = [
            'email' => 'test@example.com',
            'name' => 'Test User',
        ];

        $result = $this->validator->validate($data);

        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals('Test User', $result['name']);
    }

    public function testValidateFailsWithMissingEmail(): void
    {
        $data = ['name' => 'Test User'];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Email is required');

        $this->validator->validate($data);
    }

    // Add more test cases for each validation rule
}
```

## Common Validation Rules

### Email
```php
$validator
    ->email('email', false, 'Valid email required')
    ->requirePresence('email', 'create')
    ->notEmptyString('email', 'Email cannot be empty')
    ->maxLength('email', 255);
```

### String with Length
```php
$validator
    ->requirePresence('name', 'create')
    ->notEmptyString('name', 'Name required')
    ->minLength('name', 2, 'At least 2 characters')
    ->maxLength('name', 100, 'Maximum 100 characters');
```

### Positive Integer
```php
$validator
    ->requirePresence('id', 'create')
    ->integer('id', 'Must be integer')
    ->greaterThan('id', 0, 'Must be positive');
```

### Boolean (Optional)
```php
$validator
    ->boolean('is_active', 'Must be true or false')
    ->allowEmptyString('is_active');
```

### Date
```php
$validator
    ->date('start_date', ['ymd'], 'Format: YYYY-MM-DD')
    ->requirePresence('start_date');
```

### Enum/Choice
```php
$validator
    ->requirePresence('status', 'create')
    ->inList('status', ['pending', 'approved', 'rejected'],
        'Status must be pending, approved, or rejected');
```

### URL
```php
$validator
    ->url('website', 'Invalid URL format')
    ->allowEmptyString('website');
```

## Error Response Format

When validation fails, the API returns:

```json
{
  "error": {
    "id": "err_...",
    "code": "VALIDATION_ERROR",
    "message": "Email is required",
    "status": 422,
    "details": {
      "errors": {
        "email": ["Email is required"],
        "name": ["Name must be at least 2 characters"]
      }
    }
  },
  "meta": {
    "timestamp": "2025-12-28T14:30:00+00:00",
    "version": "1.0"
  }
}
```

## Testing Tips

1. **Test success cases** - Valid data should return sanitized data
2. **Test each validation rule** - One test per rule
3. **Test edge cases** - Empty strings, whitespace, boundaries
4. **Test error messages** - Ensure user-friendly messages
5. **Test multiple errors** - ValidationException should contain all errors

## Example: Login Request

```php
// src/Validator/Request/LoginRequest.php
class LoginRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->email('email', false, 'Valid email required')
            ->requirePresence('email', 'create', 'Email required')
            ->notEmptyString('email');

        $validator
            ->requirePresence('password', 'create', 'Password required')
            ->notEmptyString('password', 'Password cannot be empty')
            ->minLength('password', 8, 'Password must be at least 8 characters');

        return $validator;
    }
}
```

## Benefits Over Manual Validation

### Before (Manual):
```php
public function quickRegister(): Response
{
    $data = $this->request->getData();
    $email = $data['email'] ?? null;
    $name = $data['name'] ?? null;

    if (!$email || !$name) {
        return $this->errorResponse('Email and name required', 400);
    }

    // No type checking, no email format validation, inconsistent errors
}
```

### After (Request Validator):
```php
public function quickRegister(
    QuickRegisterService $service,
    QuickRegisterRequest $validator
): Response {
    try {
        $validated = $validator->validate($this->request->getData());
        // $validated is guaranteed to have valid email, name, etc.

        $result = $service->quickRegister($validated);
        return $this->jsonResponse($result, 201);
    } catch (ValidationException $e) {
        return $this->errorResponse(
            $e->getMessage(),
            422,
            'VALIDATION_ERROR',
            ['errors' => $e->getErrors()]
        );
    }
}
```

## Next Steps

Apply this pattern to other endpoints:

1. `AuthController::login()` - LoginRequest
2. `AuthController::register()` - RegisterRequest
3. `AuthController::changePassword()` - ChangePasswordRequest
4. `RegistrationsController::add()` - CreateRegistrationRequest
5. `LeaguesController::add()` - CreateLeagueRequest

Each validator should have comprehensive unit tests ensuring all validation rules work correctly.
