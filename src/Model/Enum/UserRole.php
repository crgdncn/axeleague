<?php

declare(strict_types=1);

namespace App\Model\Enum;

/**
 * UserRole Enum
 *
 * Represents the available user roles in the system.
 * Mirrors the PostgreSQL user_role_enum type.
 *
 * @property string $value The string value of the enum
 */
enum UserRole: string
{
    /**
     * Administrator with full system access
     */
    case ADMIN = 'admin';

    /**
     * League runner who can manage matches and scoring
     */
    case LEAGUE_RUNNER = 'league_runner';

    /**
     * Player who can view own matches and statistics
     */
    case PLAYER = 'player';

    /**
     * Get a human-readable label for the role
     */
    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::LEAGUE_RUNNER => 'League Runner',
            self::PLAYER => 'Player',
        };
    }

    /**
     * Get all role values as an array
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
     * Get all roles as an associative array (value => label)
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

    /**
     * Check if this role is admin
     */
    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    /**
     * Check if this role is league runner
     */
    public function isLeagueRunner(): bool
    {
        return $this === self::LEAGUE_RUNNER;
    }

    /**
     * Check if this role is player
     */
    public function isPlayer(): bool
    {
        return $this === self::PLAYER;
    }

    /**
     * Check if this role has administrative privileges
     */
    public function hasAdminPrivileges(): bool
    {
        return $this === self::ADMIN;
    }

    /**
     * Check if this role can manage matches
     */
    public function canManageMatches(): bool
    {
        return in_array($this, [self::ADMIN, self::LEAGUE_RUNNER], true);
    }
}
