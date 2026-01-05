# Durham Axe League - Backend API

CakePHP 5 REST API backend for the Durham Axe League management system.

## Requirements

- PHP 8.1 or higher
- PostgreSQL 14 or higher
- Composer
- Apache or Nginx (with mod_rewrite enabled)

## Installation

### 1. Install Dependencies

```bash
composer install
```

### 2. Configure Environment

Copy the example environment file and configure your database credentials:

```bash
cp config/.env.example config/.env
```

Edit `config/.env` and set:

```bash
export DATABASE_URL="postgres://username:password@localhost:5432/durham_axe_league"
export JWT_SECRET="your-super-secret-jwt-key-change-in-production"
export SECURITY_SALT="your-super-secret-salt-change-in-production"
```

For testing, create `config/.env.test` with the test database URL:

```bash
export DATABASE_TEST_URL="postgres://username:password@localhost:5432/durham_axe_league_test"
```

**Important:** The test database configuration is **required** and enforced. Tests will fail with a clear error if `DATABASE_TEST_URL` is not set, preventing accidental data loss in development databases.

### 3. Create Databases

Create PostgreSQL databases for development and testing:

```bash
# Development database
createdb durham_axe_league

# Test database (required for running tests)
createdb durham_axe_league_test

# Or using psql
psql -U postgres
CREATE DATABASE durham_axe_league;
CREATE DATABASE durham_axe_league_test;
\q
```

**Note:** For parallel test execution with ParaTest, additional test databases will be created automatically (e.g., `durham_axe_league_test_1`, `durham_axe_league_test_2`, etc.).

### 4. Run Database Schema

Execute the SQL schema file to create all tables, indexes, triggers, and seed data:

```bash
psql -U postgres durham_axe_league < database/schema.sql
```

This will create:
- All database tables with proper relationships
- PostgreSQL ENUM types for status fields
- Indexes for optimized queries
- Triggers for automatic timestamp updates
- Default rulesets (Standard, Urban, Premier)
- 28 arena records

### 5. Set Permissions

Ensure the following directories are writable:

```bash
chmod -R 777 tmp/
chmod -R 777 logs/
```

### 6. Start the Server

#### Using PHP Built-in Server (Development)

```bash
bin/cake server -p 8765
```

The API will be available at `http://localhost:8765`

#### Using Apache

Configure your virtual host to point to the `webroot` directory.

Example Apache configuration:

```apache
<VirtualHost *:80>
    ServerName durham-axe.local
    DocumentRoot /path/to/backend/webroot

    <Directory /path/to/backend/webroot>
        Options Indexes FollowSymLinks MultiViews
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## API Endpoints

### Testing with Postman

A comprehensive Postman collection is included with all API endpoints pre-configured:

**Files:**
- `Durham_Axe_League.postman_collection.json` - Complete API collection
- `Durham_Axe_League.postman_environment.json` - Environment variables for local development

**Import Instructions:**
1. Open Postman
2. Click "Import" and select both JSON files
3. Select the "Durham Axe League - Local Development" environment from the environment dropdown
4. Make sure the backend server is running at `http://localhost:8765`

**Features:**
- All endpoints organized by category (Authentication, Leagues, Matches, etc.)
- Pre-configured request bodies with example data
- Parameterized URLs using environment variables (`{{league_id}}`, `{{match_id}}`, etc.)
- Automatic JWT token capture after login (stored in `{{jwt_token}}` variable)
- Bearer token authentication automatically applied to protected endpoints

**Quick Start:**
1. Use the "Login" request in the Authentication folder to get a JWT token
2. The token is automatically saved and used for subsequent authenticated requests
3. Update environment variables as needed for different resources

### Authentication

- `POST /api/auth/login` - User login
- `POST /api/auth/register` - User registration
- `GET /api/auth/me` - Get current user (requires JWT)
- `GET /api/auth/verify-email` - Verify email address (public, token-based)
- `POST /api/auth/resend-verification` - Resend verification email (public)
- `PUT /api/auth/update-email` - Update email address (protected)
- `PUT /api/auth/change-password` - Change password (protected)

### Rulesets

- `GET /api/rulesets` - Get all active rulesets
- `GET /api/rulesets/:id` - Get ruleset by ID
- `POST /api/rulesets` - Create ruleset (admin only)
- `PUT /api/rulesets/:id` - Update ruleset (admin only)
- `DELETE /api/rulesets/:id` - Delete ruleset (admin only)

### Leagues

- `GET /api/leagues` - Get all leagues
- `GET /api/leagues/:id` - Get league by ID
- `POST /api/leagues` - Create league (admin only)
- `DELETE /api/leagues/:id` - Delete league (admin only)
- `POST /api/leagues/:id/generate-schedule` - Generate match schedule (admin only)
- `GET /api/leagues/:id/weeks` - Get all weeks for a league

### Registrations

- `GET /api/registrations` - Get registrations
- `POST /api/registrations` - Create registration
- `PUT /api/registrations/:id/approve` - Approve registration (admin only)
- `PUT /api/registrations/:id/reject` - Reject registration (admin only)
- `DELETE /api/registrations/:id` - Delete registration (admin only)
- `POST /api/registrations/move` - Move registrations to different league (admin only)
- `POST /api/registrations/quick-register` - Quick register walk-in player (admin only)

### Matches

- `GET /api/matches` - Get matches (with filters)
- `GET /api/matches/:id` - Get match details
- `PUT /api/matches/move` - Move match to different week (admin only)
- `PUT /api/matches/:id/forfeit` - Record forfeit (admin only)
- `POST /api/matches/:id/record-throw` - Record a throw (league runner/admin)
- `POST /api/matches/:id/lock` - Lock match to arena (league runner/admin)
- `POST /api/matches/:id/unlock` - Unlock match (league runner/admin)

### Rounds

- `GET /api/rounds/:id/version` - Get round version number
- `GET /api/rounds/:id/changes` - Get round changes since version

### Throws

- `PUT /api/throws/:id/correct` - Correct throw (during round)
- `PUT /api/throws/:id/admin-correct` - Admin correction (anytime)
- `DELETE /api/throws/:id` - Delete throw (incomplete rounds only)

### Arenas

- `GET /api/arenas` - Get all active arenas
- `GET /api/arenas/:id` - Get arena by ID

### Scoring Devices

- `GET /api/scoring-devices` - Get all devices (league runner/admin)
- `POST /api/scoring-devices/:id/enter-scoring-mode` - Enter scoring mode
- `POST /api/scoring-devices/:id/exit-scoring-mode` - Exit scoring mode (requires password)

### Player Statistics

- `GET /api/players/:id/statistics` - Get player statistics

### Player Axe Names

- `GET /api/player-axe-names/current` - Get current user's axe name (protected)
- `PUT /api/player-axe-names/current` - Update current user's axe name (protected)
- `DELETE /api/player-axe-names/current` - Delete current user's axe name (protected)

## Authentication

The API uses JWT (JSON Web Tokens) for authentication. Include the token in the Authorization header:

```
Authorization: Bearer <your-jwt-token>
```

### Login Example

```bash
curl -X POST http://localhost:8765/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "password123"}'
```

Response:

```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "user": {
    "id": 1,
    "email": "user@example.com",
    "name": "John Doe",
    "role": "player"
  }
}
```

## User Roles

- **admin**: Full access to all endpoints
- **league_runner**: Can manage matches and scoring
- **player**: Can view own matches and statistics

## Database Schema

The complete database schema includes:

- **users** - User accounts with roles
- **rulesets** - Scoring configurations
- **leagues** - League definitions
- **weeks** - Week scheduling
- **registrations** - League registrations
- **matches** - Games between players
- **rounds** - Rounds within matches
- **throws** - Individual throws
- **arenas** - Venue/lane management
- **scoring_devices** - Device authentication
- **player_statistics** - Aggregate player stats
- **player_axe_names** - Custom player display names (with unique constraint on active names)
- **round_versions** - Version tracking for polling
- **email_verifications** - Email verification tokens and status

## Default Data

The schema includes default data:

### Default Rulesets

1. **Standard Rules**: 6-4-2 points, clutch 7pts (both inner/outer)
2. **Urban Rules**: 5-3-1 points with line scoring (4pts black/red, 2pts red/blue), clutch 5/7pts
3. **Premier Rules**: 5-3-1 points, clutch 5/7pts (no line scoring)
4. **Alternate Rules**: 5-3-1 points, clutch 5/7pts (inactive - for testing)

### Default Arenas

28 arenas (Arena 1 through Arena 28) are pre-configured for Durham location.

## Architecture

### Modern PHP 8.0+ Design

The backend leverages modern PHP features for type safety and maintainability:

- **Explicit Typed Parameters**: All service methods use explicit typed parameters with PHP 8.0+ named arguments
- **Service Layer Pattern**: Business logic encapsulated in dedicated service classes
- **Dependency Injection**: Services automatically injected via controller action parameters
- **Type Safety**: Strict typing throughout - impossible to pass wrong types to methods
- **Self-Documenting Code**: Method signatures clearly show all required and optional parameters

Example service call:
```php
$league = $leagueService->createLeague(
    name: 'Spring 2024',
    rulesetId: 1,
    dayOfWeek: 'Monday',
    time: '19:00:00',
    startDate: new DateTime('2024-03-01'),
    endDate: new DateTime('2024-04-26'),
    duration: 8,
    isMarathon: false,
    cost: 50.0,
    maxPlayers: 16,
);
```

### Key Services

- **LeagueService** - League creation, schedule generation, validation
- **MatchService** - Match lifecycle management, forfeits, arena locking
- **ScoringService** - Core scoring logic, ruleset calculations, throw recording
- **RegistrationService** - Player registration workflow, approval/rejection
- **TournamentService** - Tournament creation, bracket generation, participant management
- **EmailVerificationService** - Token generation, email verification, email changes
- **QuickRegisterService** - Walk-in player registration workflow

### Configuration

#### Environment-Specific Configuration

The application supports environment-specific configuration overrides via `config/app_local.php`:

**Purpose:**
- Local development overrides (not committed to version control)
- Test database configuration with ParaTest support
- Environment-specific settings

**Test Database Configuration:**
The `config/app_local.php` file handles automatic database isolation for parallel test execution:
- Detects `TEST_TOKEN` environment variable injected by ParaTest
- Appends token to database name (e.g., `test_db` becomes `test_db_1`, `test_db_2`)
- Each parallel test process gets its own isolated database
- Prevents race conditions and data conflicts during parallel execution

**Loading Order:**
1. `config/app.php` - Base configuration
2. `config/app_local.php` - Environment overrides (if exists)
3. ConnectionManager configured with merged settings

## Features

### Email Verification

- New users receive verification emails upon registration
- Verification tokens expire after 24 hours
- Unverified users can log in but see a verification banner
- Email change flow: old email works until new email is verified
- Admin-created accounts (quick register) skip email verification

### Player Axe Names

- Players can set custom display names (axe names) for leagues/tournaments
- Active axe names must be unique (enforced by database constraint)
- Inactive/historical axe names can be duplicated
- Length constraints: 2-100 characters

### Quick Register (Walk-in)

- Admins can quickly register walk-in players
- Automatically creates user account with temporary password
- Option to auto-approve registration
- Sets `must_change_password` flag for security

## Development

### Console Commands

The CakePHP console is available via:

```bash
bin/cake
```

### Debugging

Set `DEBUG=true` in your `.env` file to enable debug mode.

### Database Migrations

The application uses CakePHP migrations for database schema changes.

#### Running Migrations

```bash
# Run all pending migrations
bin/cake migrations migrate

# Rollback last migration
bin/cake migrations rollback

# Check migration status
bin/cake migrations status
```

#### Creating New Migrations

```bash
bin/cake bake migration MigrationName
```

#### Recent Migrations

- **AddEmailVerificationToUsers** - Adds email verification functionality with token-based verification, 24-hour expiration, and pending email change support
- **AddUniqueActiveAxeNameConstraint** - Enforces unique active player axe names via PostgreSQL partial unique index

## Testing

The application has comprehensive test coverage (1300+ tests) with both unit and integration tests.

### Test Database Configuration

**Required:** Tests require a separate test database configured via `DATABASE_TEST_URL` in `config/.env.test`:

```bash
export DATABASE_TEST_URL="postgres://username:password@localhost:5432/durham_axe_league_test"
```

The test bootstrap enforces this configuration and will fail with a clear error if not set, preventing accidental execution against development databases.

**Test Database Setup:**
```bash
# Create test database
createdb durham_axe_league_test

# The test bootstrap automatically runs migrations before each test suite
```

### Running All Tests

```bash
vendor/bin/phpunit
```

### Running Specific Test Suites

```bash
# Unit tests only (fast, mocked dependencies)
vendor/bin/phpunit --testsuite unit

# Integration tests only (slower, real database)
vendor/bin/phpunit --testsuite integration

# Specific test file
vendor/bin/phpunit tests/TestCase/Unit/Controller/Api/AuthControllerUnitTest.php

# Specific test method
vendor/bin/phpunit --filter testCreateLeague tests/TestCase/Unit/Service/Entity/LeagueServiceTest.php
```

### Parallel Test Execution with ParaTest

Run tests in parallel for faster execution:

```bash
# Run all tests in parallel (automatically detects CPU cores)
vendor/bin/paratest

# Specify number of parallel processes
vendor/bin/paratest -p4

# Run specific test suite in parallel
vendor/bin/paratest --testsuite unit
vendor/bin/paratest --testsuite integration
```

**How ParaTest Works:**
- Automatically creates isolated test databases for each process (e.g., `durham_axe_league_test_1`, `durham_axe_league_test_2`)
- Database isolation handled via `config/app_local.php` using the `TEST_TOKEN` environment variable
- Each parallel process gets its own database to prevent conflicts
- Significantly faster test execution on multi-core systems

**Example:** With 4 cores, tests run in ~25% of the sequential time.

### Test Architecture

The test suite is organized into two complementary approaches:

#### Unit Tests (`tests/TestCase/Unit/`)
- **Fast execution** - Mock all dependencies
- **Isolated testing** - Test single units of code
- **Controller tests** - Mock services and tables, verify HTTP responses
- **Service tests** - Mock database tables, test business logic
- **Reflection testing** - Test protected methods with pure business logic

Example reflection test:
```php
public function testCalculatePoints(): void
{
    $reflection = new ReflectionClass($this->service);
    $method = $reflection->getMethod('calculatePoints');
    $method->setAccessible(true);

    $points = $method->invoke($this->service, 'bullseye', false, $ruleset);

    $this->assertEquals(6, $points);
}
```

#### Integration Tests (`tests/TestCase/Integration/`)
- **Real database** - Uses test database with fixtures
- **End-to-end testing** - Tests complete workflows
- **Complex scenarios** - Multi-table operations, transactions
- **API testing** - Full HTTP request/response cycle

#### Fixtures (`tests/Fixture/`)
- Provide consistent test data
- Isolated from development/production databases
- Reset between test runs

### Test Coverage Philosophy

- **Unit tests** for isolated business logic, calculations, and validations
- **Integration tests** for complex database interactions and workflows
- Protected methods with pure logic tested via reflection in unit tests
- Public methods requiring database state tested in integration tests
- 100% coverage goal for critical business logic (scoring, registration, tournaments)

### Code Coverage

Generate coverage reports with:

```bash
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-html coverage/
```

View the report by opening `coverage/index.html` in a browser.

### Code Quality

Format code with Laravel Pint (PER preset):

```bash
# Format all files
vendor/bin/pint

# Format specific file
vendor/bin/pint src/Controller/Api/MatchesController.php

# Check formatting without making changes
vendor/bin/pint --test
```

#### Code Style Standards
- **PSR-12** compliance via Laravel Pint
- **Strict typing** - `declare(strict_types=1)` in all files
- **Type hints** - All method parameters and return types explicitly typed
- **Named parameters** - PHP 8.0+ named arguments for clarity
- **No nullable abuse** - Explicit defaults over null coalescing where possible

## Production Deployment

1. Set `DEBUG=false` in `.env`
2. Use strong JWT_SECRET and SECURITY_SALT values
3. Configure proper database credentials
4. Set up SSL/HTTPS
5. Configure CORS for your frontend domain
6. Use a production-ready web server (Apache/Nginx)
7. Enable OPcache for better performance

## CORS Configuration

CORS is configured in `src/Application.php`. Update the `allowOrigins` setting to match your frontend domain in production:

```php
->add(new CorsMiddleware([
    'allowOrigins' => ['https://your-frontend-domain.com'],
    // ...
]))
```

## Troubleshooting

### Database Connection Issues

Ensure PostgreSQL is running and credentials are correct in `.env`:

```bash
psql -U postgres -c "SELECT version();"
```

### Permission Errors

Ensure tmp/ and logs/ directories are writable:

```bash
chmod -R 777 tmp/ logs/
```

### JWT Errors

Ensure JWT_SECRET is set in `.env` and the firebase/php-jwt package is installed:

```bash
composer require firebase/php-jwt
```

## Support

For issues and feature requests, please create an issue in the project repository.

## License

MIT License
