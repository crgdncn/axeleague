# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a CakePHP 5 REST API backend for the Durham Axe League management system. It manages league scheduling, match scoring, player registrations, and real-time score tracking for axe throwing competitions.

**Tech Stack:**
- PHP 8.1+
- CakePHP 5
- PostgreSQL 14+
- JWT authentication (firebase/php-jwt)
- PHPUnit for testing

## Essential Commands

### Development Server
```bash
# Start development server
bin/cake server -p 8765

# The API will be available at http://localhost:8765
```

### Database
```bash
# Initial database setup (PostgreSQL must be running)
createdb durham_axe_league
psql -U postgres durham_axe_league < database/schema.sql

# Run migrations
bin/cake migrations migrate

# Rollback migration
bin/cake migrations rollback
```

### Testing
```bash
# Run all tests
vendor/bin/phpunit

# Run only unit tests
vendor/bin/phpunit --testsuite unit

# Run only integration tests
vendor/bin/phpunit --testsuite integration

# Run specific test file
vendor/bin/phpunit tests/TestCase/Unit/Controller/Api/MatchesControllerUnitTest.php

# Run tests with coverage
vendor/bin/phpunit --coverage-html coverage/
```

### Code Quality
```bash
# Format code with Laravel Pint (PER preset)
vendor/bin/pint

# Fix specific file
vendor/bin/pint src/Controller/Api/MatchesController.php
```

### CakePHP Console
```bash
# List all available commands
bin/cake

# Generate code scaffolding
bin/cake bake controller Users
bin/cake bake model Users
bin/cake bake template Users

# Interactive console
bin/cake console
```

## Architecture Overview

### Service Layer Pattern
The application uses a **service layer** to encapsulate business logic, keeping controllers thin. Services are registered via dependency injection in `AppServiceProvider`.

**Service Structure:**
- `Service/Entity/` - Domain services for specific entities (LeagueService, MatchService, ScoringService, etc.)
- `Service/JwtAuthTokenService.php` - JWT token generation/validation
- `Service/ApiAuthService.php` - Authentication logic

**Key Services:**
- **ScoringService**: Core scoring logic - calculates points based on rulesets, records throws, updates round scores
- **MatchService**: Match lifecycle management, schedule generation, forfeits
- **LeagueService**: League creation, schedule generation algorithm
- **RegistrationService**: Player registration approval/rejection workflow

**Example:** When recording a throw, the flow is:
1. `MatchesController::recordThrow()` validates request
2. Calls `ScoringService::recordThrow()` which handles all business logic
3. Service coordinates between Matches, Rounds, Throws, and Rulesets tables
4. Updates round scores and checks completion criteria

### Authentication & Authorization
- JWT-based authentication via `JwtAuthenticationMiddleware`
- Tokens decoded and user identity attached to request as `$request->getAttribute('identity')`
- Public routes (login, register) defined in middleware
- Controllers extend `ApiController` which provides role-checking helpers:
  - `requireAdmin()` - Admin-only endpoints
  - `requireLeagueRunner()` - League runner or admin
  - `getCurrentUser()` - Get authenticated user

**User Roles:** admin, league_runner, player (defined in `UserRole` enum)

### Real-time Scoring Architecture
The system supports real-time score updates using a **version-based polling mechanism**:
- `round_versions` table tracks changes to rounds
- Clients poll `GET /api/rounds/:id/version` to check for updates
- When version changes, clients fetch `GET /api/rounds/:id/changes` for deltas
- Triggers automatically update versions when throws are added/modified

### Database Schema Highlights
- **Rulesets** define scoring rules (bullseye points, clutch scoring, line scoring)
- **Leagues** have weeks, which contain matches
- **Matches** have multiple rounds (best-of-N)
- **Rounds** contain throws from both players
- **Throws** are individual axe throws with target zone and points
- **Arenas** represent physical lanes/targets
- PostgreSQL ENUMs for: user_role, match_status, registration_status, target_zone, day_of_week

**Important Relationships:**
- League → Ruleset (defines scoring)
- League → Weeks → Matches
- Match → Rounds → Throws
- User registers for League via Registrations

### Testing Architecture
Tests are organized into two suites:
- **Unit tests** (`tests/TestCase/Unit/`) - Mock dependencies, test controllers/services in isolation
- **Integration tests** (`tests/TestCase/Integration/`) - Use real database with fixtures
- Base classes: `IntegrationTestCase`, `UnitTestCase`
- Fixtures in `tests/Fixture/` provide test data
- Test database schema: `tests/schema.php`

**Testing Philosophy:**
- **Unit tests** focus on isolated business logic with mocked dependencies
- **Integration tests** verify complex interactions with real database
- Protected methods containing pure business logic are tested via reflection in unit tests
- Public methods requiring complex database setup are deferred to integration tests

**Reflection-Based Testing Pattern:**

Services often contain protected methods with pure business logic (calculations, determinations) that should be tested in isolation. We use PHP's Reflection API to test these methods without complex database setup.

Example pattern from `ScoringServiceTest.php`:

```php
/**
 * Test the protected calculatePoints method
 */
public function testCalculatePointsForBullseye(): void
{
    // Arrange
    $ruleset = (object) [
        'bullseye_points' => 6,
        'middle_ring_points' => 4,
        // ... other ruleset properties
    ];

    // Act - invoke protected method via reflection
    $points = $this->invokeCalculatePoints('bullseye', false, $ruleset);

    // Assert
    $this->assertEquals(6, $points);
}

/**
 * Helper method to invoke protected methods using reflection
 */
private function invokeCalculatePoints(string $targetZone, bool $isClutch, object $ruleset): int
{
    $reflection = new ReflectionClass($this->service);
    $method = $reflection->getMethod('calculatePoints');
    $method->setAccessible(true);

    return $method->invoke($this->service, $targetZone, $isClutch, $ruleset);
}
```

**When to use reflection tests:**
- ✅ Protected methods with pure business logic (calculations, validations)
- ✅ Methods that transform data without database operations
- ✅ Decision-making logic (determining winners, calculating scores)
- ❌ Methods that require complex database state
- ❌ Methods that coordinate multiple table operations

**Services with reflection-based tests:**
- `ScoringService`: `calculatePoints()`, `updateRoundScores()`, `completeRound()`
- `ThrowService`: `calculatePoints()`, `updateRoundScores()`, `recalculateRoundWinner()`, `recalculateMatchWinner()`, `incrementRoundVersion()`
- Tests for complex public methods like `recordThrow()` and `correctThrow()` are marked as skipped with comments directing to integration tests

### Middleware Stack (in order)
1. **CorsMiddleware** - CORS headers (must be first for preflight)
2. **ErrorHandlerMiddleware** - Exception handling
3. **AssetMiddleware** - Static assets
4. **RoutingMiddleware** - Route matching
5. **BodyParserMiddleware** - Parse JSON/XML request bodies
6. **JwtAuthenticationMiddleware** - JWT validation (skips public routes)

### Configuration
- `config/app.php` - Main application config
- `config/.env` - Environment variables (DATABASE_URL, JWT_SECRET, SECURITY_SALT)
- `config/routes.php` - All API routes under `/api` prefix
- JWT config: `Configure::read('Jwt.secret')` and `Configure::read('Jwt.algorithm')`

### Key Conventions
- All timestamps: `created` and `modified` columns (auto-updated via triggers)
- API responses: Use `jsonResponse()` and `errorResponse()` from ApiController
- Route prefixes: All routes use `/api` prefix, then controller name
- Resource routes: CakePHP's `$routes->resources()` for RESTful endpoints

## Development Workflow

### Adding a New Feature
1. Create migration if DB changes needed: `bin/cake bake migration AddFieldToTable`
2. Create/update Table class in `src/Model/Table/`
3. Create/update Entity class in `src/Model/Entity/`
4. Create/update Service in `src/Service/Entity/`
5. Register service in `AppServiceProvider`
6. Create/update Controller in `src/Controller/Api/`
7. Add routes in `config/routes.php`
8. Write tests in `tests/TestCase/`
9. Create fixtures if needed in `tests/Fixture/`

### Common Patterns
**Accessing current user in controllers:**
```php
$user = $this->getCurrentUser(); // Returns stdClass with user data from JWT
```

**Querying with associations:**
```php
$match = $this->fetchTable('Matches')->get($id, [
    'contain' => ['Leagues.Rulesets', 'Rounds.Throws'],
]);
```

**Service dependency injection (via action method parameters):**
```php
// Services are automatically injected as action parameters
public function move(MatchService $matchService)
{
    $match = $matchService->moveMatch($matchId, $newWeekId);
}

// Works with route parameters too
public function delete($id, LeagueService $leagueService)
{
    $leagueService->deleteLeague((int) $id);
}
```

## Important Notes

- The schedule generation algorithm (`LeagueService::generateSchedule()`) creates round-robin matches ensuring all players compete
- Scoring logic varies by ruleset - always use `ScoringService::calculatePoints()` rather than hardcoding
- Match locking system prevents concurrent score updates on same arena
- Player statistics are calculated and cached in `player_statistics` table
- Marathon leagues use special scheduling (play all weeks simultaneously)