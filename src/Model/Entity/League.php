<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class League extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'ruleset_id' => true,
        'day_of_week' => true,
        'time' => true,
        'start_date' => true,
        'end_date' => true,
        'duration' => true,
        'is_marathon' => true,
        'cost' => true,
        'min_players' => true,
        'max_players' => true,
        'enrolled_players' => true,
        'schedule_generated' => true,
        'created' => true,
        'modified' => true,
        'ruleset' => true,
        'weeks' => true,
        'registrations' => true,
        'arenas' => true,
    ];

    protected array $_virtual = ['enrolled_players'];

    /**
     * Calculate enrolled players from approved registrations
     * This is a virtual field that counts approved registrations dynamically
     */
    protected function _getEnrolledPlayers(): int
    {
        // If registrations are loaded, count approved ones
        if (isset($this->registrations) && is_array($this->registrations)) {
            return collection($this->registrations)
                ->filter(fn($registration) => $registration->status === 'approved')
                ->count();
        }

        // If database field is set, use that (for queries without eager loading)
        if (isset($this->_fields['enrolled_players'])) {
            return (int) $this->_fields['enrolled_players'];
        }

        // Default to 0 if no data available
        return 0;
    }
}
