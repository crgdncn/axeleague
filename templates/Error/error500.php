<?php

/**
 * @var \Cake\View\View $this
 * @var \Throwable|null $error
 */
use Cake\Core\Configure;

header('Content-Type: application/json');
http_response_code(500);

$errorData = [
    'error' => [
        'message' => 'Internal Server Error',
        'status' => 500,
    ],
];

if (Configure::read('debug') && isset($error) && $error instanceof \Throwable) {
    $errorData['error']['message'] = $error->getMessage();
    $errorData['error']['trace'] = explode("\n", $error->getTraceAsString());
    $errorData['error']['file'] = $error->getFile();
    $errorData['error']['line'] = $error->getLine();
}

echo json_encode($errorData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
