<?php

declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Core\Configure;
use Cake\Core\Configure\Engine\PhpConfig;
use Cake\Datasource\ConnectionManager;
use Cake\Log\Log;
use Cake\Utility\Security;

/*
 * Configure paths required to find CakePHP + general filepath constants
 */
require __DIR__ . '/paths.php';

/*
 * Load custom helper functions
 */
require __DIR__ . '/helpers.php';

/*
 * Bootstrap CakePHP.
 */
require CORE_PATH . 'config' . DS . 'bootstrap.php';

/*
 * Define env() helper function
 */
if (! function_exists('env')) {
    function env(string $key, $default = null)
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }

        return $value;
    }
}

/*
 * Load an environment local configuration file BEFORE loading app config
 * so env() function works in app.php
 */
if (file_exists(CONFIG . '.env')) {
    $dotenv = new \josegonzalez\Dotenv\Loader([CONFIG . '.env']);
    $dotenv->parse()
        ->putenv(true) // Allow overwriting existing environment variables
        ->toEnv(true)
        ->toServer(true);
}

try {
    Configure::config('default', new PhpConfig());
    Configure::load('app', 'default', false);

    // Load local configuration if it exists
    // This allows environment-specific overrides (including ParaTest support)
    if (file_exists(CONFIG . 'app_local.php')) {
        Configure::load('app_local', 'default', true);
    }
} catch (\Exception $e) {
    exit($e->getMessage() . "\n");
}

/*
 * When debug = true the metadata cache should only last
 * for a short time.
 */
if (Configure::read('debug')) {
    Configure::write('Cache._cake_model_.duration', '+2 minutes');
    Configure::write('Cache._cake_core_.duration', '+2 minutes');
}

/*
 * Set server timezone to UTC.
 */
date_default_timezone_set('UTC');

/*
 * Configure the mbstring extension to use the correct encoding.
 */
mb_internal_encoding(Configure::read('App.encoding'));

/*
 * Register application error and exception handlers.
 * CakePHP 5 handles this automatically via the Error config
 */
// Error handling is configured in config/app.php

/*
 * Setup logging
 */
if (! Log::getConfig('debug')) {
    Log::setConfig(Configure::consume('Log'));
}

/*
 * Setup cache
 */
if (! Cache::getConfig('_cake_core_')) {
    Cache::setConfig(Configure::consume('Cache'));
}

/*
 * Setup database connections
 */
ConnectionManager::setConfig(Configure::consume('Datasources'));

/*
 * Set the default server timezone.
 */
date_default_timezone_set(Configure::read('App.defaultTimezone'));

/*
 * Configure Security salt
 */
Security::setSalt(Configure::read('Security.salt'));
