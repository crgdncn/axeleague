<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * BlackoutDate Entity
 *
 * Represents a blackout period (holiday, tournament, venue closure)
 * during which league weeks should not be scheduled.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property Date $start_date
 * @property Date $end_date
 * @property bool $is_active
 * @property DateTime $created
 * @property DateTime $modified
 */
class BlackoutDate extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'name' => true,
        'description' => true,
        'start_date' => true,
        'end_date' => true,
        'is_active' => true,
        'created' => true,
        'modified' => true,
    ];
}
