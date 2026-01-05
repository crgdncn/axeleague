<?php

declare(strict_types=1);

namespace App\Model\Enum;

/**
 * LeagueStatus Enum
 *
 * Represents the available league statuses for filtering.
 * Used for querying leagues by their current state.
 *
 * @property string $value The string value of the enum
 */
enum LeagueStatus: string
{
    /**
     * Leagues that haven't started yet and don't have schedule generated
     */
    case UPCOMING = 'upcoming';

    /**
     * Leagues currently in progress (started or schedule generated) but not finished
     */
    case ACTIVE = 'active';

    /**
     * Leagues that have finished
     */
    case COMPLETED = 'completed';

    /**
     * Get a human-readable label for the status
     */
    public function label(): string
    {
        return match ($this) {
            self::UPCOMING => 'Upcoming',
            self::ACTIVE => 'Active',
            self::COMPLETED => 'Completed',
        };
    }

    /**
     * Get all status values as an array
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return collection(self::cases())
            ->map(fn($case) => $case->value)
            ->toArray();
    }

    /**
     * Get all statuses as an associative array (value => label)
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
