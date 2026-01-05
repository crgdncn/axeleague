<?php

/**
 * @var \Cake\View\View $this
 * @var \Throwable|null $error
 */
use Cake\Core\Configure;

header('Content-Type: application/json');
http_response_code($this->response->getStatusCode());

$message = 'Bad Request';
if (isset($error) && $error instanceof \Throwable) {
    $message = $error->getMessage();
}

$errorData = [
    'error' => [
        'message' => $message,
        'status' => $this->response->getStatusCode(),
    ],
];

if (Configure::read('debug') && isset($error) && $error instanceof \Throwable) {
    $errorData['error']['trace'] = explode("\n", $error->getTraceAsString());
}

echo json_encode($errorData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
