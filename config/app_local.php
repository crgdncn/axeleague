<?php

declare(strict_types=1);

use Cake\Database\Connection;
use Cake\Database\Driver\Postgres;

return [
    'Datasources' => [
        'default' => [
            'className' => Connection::class,
            'driver' => Postgres::class,
            'persistent' => false,
            'timezone' => 'UTC',
            'url' => env('DATABASE_URL'),
            'encoding' => 'utf8',
            'flags' => [],
            'cacheMetadata' => true,
            'log' => false,
            'quoteIdentifiers' => true,
        ],
    ],
];
