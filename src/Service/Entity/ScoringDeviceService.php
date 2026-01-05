<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class ScoringDeviceService
{
    use LocatorAwareTrait;

    public function getDevices(): array
    {
        $devicesTable = $this->fetchTable('ScoringDevices');

        return $devicesTable->find()
            ->contain(['Lanes.Arenas'])
            ->where(['ScoringDevices.is_active' => true])
            ->toArray();
    }

    public function enterScoringMode(int $deviceId, int $userId): object
    {
        $devicesTable = $this->fetchTable('ScoringDevices');
        $device = $devicesTable->get($deviceId);

        $device->is_in_scoring_mode = true;
        $device->authenticated_by = $userId;
        $device->authenticated_at = new DateTime();

        if (! $devicesTable->save($device)) {
            throw new \RuntimeException('Failed to enter scoring mode');
        }

        return $device;
    }

    public function exitScoringMode(
        int $deviceId,
        string $password,
        int $userId,
    ): object {
        // Verify password
        $usersTable = $this->fetchTable('Users');
        $currentUser = $usersTable->get($userId);

        if (! password_verify($password, $currentUser->password)) {
            throw new \RuntimeException('Invalid password');
        }

        $devicesTable = $this->fetchTable('ScoringDevices');
        $device = $devicesTable->get($deviceId);
        $device->is_in_scoring_mode = false;
        $device->last_used_at = new DateTime();

        if (! $devicesTable->save($device)) {
            throw new \RuntimeException('Failed to exit scoring mode');
        }

        return $device;
    }
}
