<?php

declare(strict_types=1);

/**
 * Test runner bootstrap.
 *
 * Add additional configuration/setup your tests need here.
 */
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Disable deprecation warnings in tests
error_reporting(E_ALL & ~E_USER_DEPRECATED);

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

if (!defined('ROOT')) {
    define('ROOT', dirname(__DIR__));
}

if (!defined('CONFIG')) {
    define('CONFIG', ROOT . DS . 'config' . DS);
}

// Load .env.test if it exists
if (file_exists(CONFIG . '.env.test')) {
    $dotenv = new \josegonzalez\Dotenv\Loader([CONFIG . '.env.test']);
    $dotenv->parse()
        ->putenv(true)
        ->toEnv(true)
        ->toServer(true);
}

// Load app bootstrap
require_once CONFIG . 'bootstrap.php';

// Load test-specific configuration (handles ParaTest TEST_TOKEN)
use Cake\Core\Configure;
use Cake\Database\Driver\Postgres;
use Cake\Datasource\ConnectionManager;

Configure::load('app_test', 'default', true);

// Apply test datasource configuration to ConnectionManager
$testDatasource = Configure::read('Datasources.test');
if ($testDatasource) {
    ConnectionManager::drop('test');
    ConnectionManager::setConfig('test', $testDatasource);
}

// Configure error handling to suppress deprecations in tests

Configure::write('Error.errorLevel', E_ALL & ~E_USER_DEPRECATED);
Configure::write('Error.ignoredDeprecationPaths', [
    'vendor/cakephp/cakephp/src/I18n/I18n.php',
]);
use Cake\Mailer\TransportFactory;
use Migrations\Migrations;

// Verify test database is configured
// The test connection is configured in app_local.php with ParaTest support
if (!env('DATABASE_TEST_URL')) {
    throw new \RuntimeException(
        'Test database not configured. Please set DATABASE_TEST_URL in your .env.test file.' . PHP_EOL
        . 'Example: DATABASE_TEST_URL=postgres://user:password@localhost/durham_axe_league_test',
    );
}

// Ensure test connection exists (should be configured via app_local.php)
if (!ConnectionManager::getConfig('test')) {
    throw new \RuntimeException(
        'Test database connection not configured. Check that config/app_local.php is being loaded.',
    );
}

// Configure email transport for testing (don't actually send emails)
TransportFactory::setConfig('default', [
    'className' => 'Debug',
]);

// Configure email defaults for tests
Configure::write('Email.default', [
    'transport' => 'default',
    'from' => ['test@example.com' => 'Test App'],
    'charset' => 'utf-8',
    'headerCharset' => 'utf-8',
]);

// Check if test database exists and create it if it doesn't
try {
    $testConfig = ConnectionManager::getConfig('test');

    // CakePHP parses URL into individual params, so use those
    if (isset($testConfig['database']) && $testConfig['database']) {
        $dbName = $testConfig['database'];
        $host = $testConfig['host'] ?? 'localhost';
        $port = $testConfig['port'] ?? '5432';
        $username = $testConfig['username'] ?? '';
        $password = $testConfig['password'] ?? '';

        // Build admin connection config (not URL to avoid parsing issues)
        $adminConfig = [
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'password' => $password,
            'database' => 'postgres',
            'driver' => Postgres::class,
        ];

        // Create temporary connection to postgres database
        $adminConnection = new \Cake\Database\Connection($adminConfig);

        // Check if database exists
        $result = $adminConnection->execute(
            "SELECT 1 FROM pg_database WHERE datname = ?",
            [$dbName],
        )->fetch();

        if (!$result) {
            // Database doesn't exist, create it
            // Use quoted identifier for safety
            $quotedDbName = '"' . str_replace('"', '""', $dbName) . '"';
            $adminConnection->execute("CREATE DATABASE {$quotedDbName}");
        }

        // Close the admin connection to avoid transaction state issues
        $adminConnection->getDriver()->disconnect();
        unset($adminConnection);
    }
} catch (\Exception $e) {
    // Re-throw the exception - we need the database to exist for tests to run
    throw new \RuntimeException(
        "Failed to create test database: {$e->getMessage()}",
        0,
        $e,
    );
}

