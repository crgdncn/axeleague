<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Application;
use Cake\Http\Server;

// Bootstrap the application
$server = new Server(new Application(dirname(__DIR__) . '/config'));

$response = $server->run();

// Emit the response for PHP built-in server
if (php_sapi_name() === 'cli-server') {
    // Send status code
    http_response_code($response->getStatusCode());

    // Send headers
    foreach ($response->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header(sprintf('%s: %s', $name, $value), false);
        }
    }

    // Send body
    echo $response->getBody();
}
