<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\Chronos\ChronosDate;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class BlackoutDateService
{
    use LocatorAwareTrait;

    public function createBlackoutDate(
        string $name,
        ?string $description,
        DateTime|ChronosDate $startDate,
        DateTime|ChronosDate $endDate,
        bool $isActive = true,
    ): object {
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');

        $data = [
            'name' => $name,
            'description' => $description,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => $isActive,
        ];

        $blackoutDate = $blackoutDatesTable->newEntity($data);

        if (! $blackoutDatesTable->save($blackoutDate)) {
            throw new \RuntimeException('Failed to create blackout date');
        }

        return $blackoutDate;
    }

    public function updateBlackoutDate(
        int $id,
        string $name,
        ?string $description,
        DateTime|ChronosDate $startDate,
        DateTime|ChronosDate $endDate,
        bool $isActive = true,
    ): object {
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');
        $blackoutDate = $blackoutDatesTable->get($id);

        $data = [
            'name' => $name,
            'description' => $description,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => $isActive,
        ];

        $blackoutDate = $blackoutDatesTable->patchEntity($blackoutDate, $data);

        if (! $blackoutDatesTable->save($blackoutDate)) {
            throw new \RuntimeException('Failed to update blackout date');
        }

        return $blackoutDate;
    }

    public function deleteBlackoutDate(int $id): bool
    {
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');
        $blackoutDate = $blackoutDatesTable->get($id);

        if (! $blackoutDatesTable->delete($blackoutDate)) {
            throw new \RuntimeException('Failed to delete blackout date');
        }

        return true;
    }

    public function getActiveBlackouts(): array
    {
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');

        return $blackoutDatesTable->find()
            ->where(['is_active' => true])
            ->orderBy(['start_date' => 'ASC'])
            ->toArray();
    }

    /**
     * Check if a given date falls within any active blackout period
     *
     * @param DateTime $date The date to check
     * @return object|null The blackout date object if found, null otherwise
     */
    public function isDateBlackedOut(DateTime $date): ?object
    {
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');

        return $blackoutDatesTable->find()
            ->where([
                'is_active' => true,
                'start_date <=' => $date,
                'end_date >=' => $date,
            ])
            ->first();
    }

    /**
     * Get all active blackouts that fall within or overlap a date range
     *
     * @param DateTime $start Start of range
     * @param DateTime $end End of range
     * @return array Array of blackout date objects
     */
    public function getBlackoutsInRange(DateTime $start, DateTime $end): array
    {
        $blackoutDatesTable = $this->fetchTable('BlackoutDates');

        return $blackoutDatesTable->find()
            ->where([
                'is_active' => true,
                'OR' => [
                    // Blackout starts within range
                    [
                        'start_date >=' => $start,
                        'start_date <=' => $end,
                    ],
                    // Blackout ends within range
                    [
                        'end_date >=' => $start,
                        'end_date <=' => $end,
                    ],
                    // Blackout spans entire range
                    [
                        'start_date <=' => $start,
                        'end_date >=' => $end,
                    ],
                ],
            ])
            ->orderBy(['start_date' => 'ASC'])
            ->toArray();
    }
}
