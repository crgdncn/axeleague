<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddUniqueActiveAxeNameConstraint extends BaseMigration
{
    /**
     * Up Method.
     *
     * Adds a partial unique index to ensure active axe names are unique.
     * This allows duplicate axe names when is_current = false, but enforces
     * uniqueness when is_current = true.
     *
     * @return void
     */
    public function up(): void
    {
        // Add partial unique index for active axe names
        // PostgreSQL syntax: CREATE UNIQUE INDEX ... WHERE condition
        $this->execute(
            "CREATE UNIQUE INDEX IF NOT EXISTS unique_active_axe_names
             ON player_axe_names (axe_name)
             WHERE is_current = true",
        );
    }

    /**
     * Down Method.
     *
     * Removes the partial unique index.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop the unique index
        $this->execute(
            "DROP INDEX IF EXISTS unique_active_axe_names",
        );
    }
}
