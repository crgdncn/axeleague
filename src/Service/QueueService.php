<?php

declare(strict_types=1);

namespace App\Service;

use Cake\Queue\QueueManager;

/**
 * Service wrapper for QueueManager to enable mocking in tests
 */
class QueueService
{
    /**
     * Push a job onto the queue
     *
     * @param string $className Job class name
     * @param array $data Job data
     * @param array $options Queue options
     * @return void
     */
    public function push(string $className, array $data = [], array $options = []): void
    {
        QueueManager::push($className, $data, $options);
    }
}
