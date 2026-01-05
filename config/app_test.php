<?php

declare(strict_types=1);

use Cake\Database\Connection;
use Cake\Database\Driver\Postgres;

$testDbUrl = env('DATABASE_TEST_URL');

// Handle ParaTest parallel execution - append TEST_TOKEN to database name
if ($testToken = env('TEST_TOKEN')) {
    // Parse the URL and append token to database name
    $urlParts = parse_url($testDbUrl);
    $dbName = ltrim($urlParts['path'] ?? '', '/');
    $urlParts['path'] = '/' . $dbName . '_' . $testToken;

    // Reconstruct the URL properly
    $testDbUrl = sprintf(
        '%s://%s%s%s%s%s',
        $urlParts['scheme'],
        isset($urlParts['user']) ? $urlParts['user'] . (isset($urlParts['pass']) ? ':' . $urlParts['pass'] : '') . '@' : '',
        $urlParts['host'],
        isset($urlParts['port']) ? ':' . $urlParts['port'] : '',
        $urlParts['path'],
        isset($urlParts['query']) ? '?' . $urlParts['query'] : '',
    );
}

return [
    'Datasources' => [
        'test' => [
            'className' => Connection::class,
            'driver' => Postgres::class,
            'persistent' => false,
            'timezone' => 'UTC',
            'url' => $testDbUrl,
            'encoding' => 'utf8',
            'flags' => [],
            'cacheMetadata' => true,
            'log' => false,
            'quoteIdentifiers' => true,
        ],
    ],
];
