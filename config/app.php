<?php

declare(strict_types=1);

use Cake\Database\Connection;
use Cake\Database\Driver\Postgres;
use Cake\Log\Engine\FileLog;
use Cake\Mailer\Transport\MailTransport;
use Cake\TestSuite\Fixture\TransactionStrategy;

return [
    'debug' => filter_var(env('DEBUG', true), FILTER_VALIDATE_BOOLEAN),

    'App' => [
        'namespace' => 'App',
        'encoding' => env('APP_ENCODING', 'UTF-8'),
        'defaultLocale' => env('APP_DEFAULT_LOCALE', 'en_US'),
        'defaultTimezone' => env('APP_DEFAULT_TIMEZONE', 'UTC'),
        'base' => false,
        'dir' => 'src',
        'webroot' => 'webroot',
        'wwwRoot' => WWW_ROOT,
        'fullBaseUrl' => false,
        'imageBaseUrl' => 'img/',
        'cssBaseUrl' => 'css/',
        'jsBaseUrl' => 'js/',
        'paths' => [
            'plugins' => [ROOT . DS . 'plugins' . DS],
            'templates' => [ROOT . DS . 'templates' . DS],
            'locales' => [RESOURCES . 'locales' . DS],
        ],
    ],

    'Security' => [
        'salt' => env('SECURITY_SALT', '__SALT__'),
    ],

    'Jwt' => [
        'secret' => env('JWT_SECRET', 'your-secret-key-change-in-production'),
        'algorithm' => 'HS256',
        'expiration' => 86400, // 24 hours
    ],

    'Cors' => [
        'allowedOrigins' => array_filter(
            array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000'))),
        ),
    ],

    'Email' => [
        'default' => [
            'transport' => 'default',
            'from' => [
                env(
                    'EMAIL_FROM_ADDRESS',
                    'noreply@durhamaxe.com',
                ) => env(
                    'EMAIL_FROM_NAME',
                    'Durham Axe League',
                ),
            ],
            'charset' => 'utf-8',
            'headerCharset' => 'utf-8',
        ],
    ],

    'EmailTransport' => [
        'default' => [
            'className' => MailTransport::class,
            'host' => env('SMTP_HOST', 'localhost'),
            'port' => (int) env('SMTP_PORT', 587),
            'timeout' => 30,
            'username' => env('SMTP_USERNAME'),
            'password' => env('SMTP_PASSWORD'),
            'tls' => filter_var(env('SMTP_TLS', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    'VerificationToken' => [
        'expiration' => 86400, // 24 hours in seconds
    ],

    'Datasources' => [
        'default' => [
            'className' => Connection::class,
            'driver' => Postgres::class,
            'persistent' => false,
            'timezone' => 'UTC',
            'url' => env('DATABASE_URL', null),
            'encoding' => 'utf8',
            'flags' => [],
            'cacheMetadata' => true,
            'log' => false,
            'quoteIdentifiers' => true,
        ],

        'test' => [
            'className' => Connection::class,
            'driver' => Postgres::class,
            'persistent' => false,
            'timezone' => 'UTC',
            'url' => env('DATABASE_TEST_URL') ?? env('DATABASE_URL'),
            'encoding' => 'utf8',
            'flags' => [],
            'cacheMetadata' => true,
            'log' => false,
            'quoteIdentifiers' => true,
        ],
    ],

    'Error' => [
        'errorLevel' => E_ALL,
        'exceptionRenderer' => 'Cake\Error\Renderer\WebExceptionRenderer',
        'skipLog' => [],
        'log' => true,
        'trace' => true,
        'ignoredDeprecationPaths' => [],
    ],

    'Log' => [
        'debug' => [
            'className' => FileLog::class,
            'path' => LOGS,
            'file' => 'debug',
            'levels' => ['notice', 'info', 'debug'],
            'url' => env('LOG_DEBUG_URL', null),
        ],
        'error' => [
            'className' => FileLog::class,
            'path' => LOGS,
            'file' => 'error',
            'levels' => ['warning', 'error', 'critical', 'alert', 'emergency'],
            'url' => env('LOG_ERROR_URL', null),
        ],
    ],

    'Cache' => [
        'default' => [
            'className' => 'Cake\Cache\Engine\FileEngine',
            'path' => CACHE,
            'url' => env('CACHE_DEFAULT_URL', null),
        ],
        '_cake_translations_' => [
            'className' => 'Cake\Cache\Engine\FileEngine',
            'prefix' => 'myapp_cake_translations_',
            'path' => CACHE . 'persistent' . DS,
            'serialize' => true,
            'duration' => '+1 years',
            'url' => env('CACHE_TRANSLATIONS_URL', null),
        ],
        '_cake_model_' => [
            'className' => 'Cake\Cache\Engine\FileEngine',
            'prefix' => 'myapp_cake_model_',
            'path' => CACHE . 'models' . DS,
            'serialize' => true,
            'duration' => '+1 years',
            'url' => env('CACHE_CAKEMODEL_URL', null),
        ],
        '_cake_routes_' => [
            'className' => 'Cake\Cache\Engine\FileEngine',
            'prefix' => 'myapp_cake_routes_',
            'path' => CACHE,
            'serialize' => true,
            'duration' => '+1 years',
            'url' => env('CACHE_CAKEROUTES_URL', null),
        ],
    ],

    'Session' => [
        'defaults' => 'php',
        'timeout' => 1440,
        'cookieTimeout' => 1440,
    ],

    'TestSuite' => [
        //        'fixtureStrategy' => TransactionStrategy::class,
    ],

    'Queue' => [
        'default' => [
            'queue' => 'default',
            'url' => env('QUEUE_URL', 'null:'),
        ],
    ],

];
