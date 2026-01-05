<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddEmailVerificationToUsers extends BaseMigration
{
    /**
     * Migrate up - add email verification columns
     */
    public function up(): void
    {
        $table = $this->table('users');

        $table->addColumn('email_verified', 'boolean', [
            'default' => false,
            'null' => false,
            'after' => 'is_active',
        ]);

        $table->addColumn('email_verified_at', 'timestamp', [
            'default' => null,
            'null' => true,
            'after' => 'email_verified',
        ]);

        $table->addColumn('verification_token', 'string', [
            'default' => null,
            'limit' => 255,
            'null' => true,
            'after' => 'email_verified_at',
        ]);

        $table->addColumn('verification_token_expires_at', 'timestamp', [
            'default' => null,
            'null' => true,
            'after' => 'verification_token',
        ]);

        $table->addColumn('pending_email', 'string', [
            'default' => null,
            'limit' => 255,
            'null' => true,
            'after' => 'verification_token_expires_at',
        ]);

        $table->addColumn('must_change_password', 'boolean', [
            'default' => false,
            'null' => false,
            'after' => 'pending_email',
        ]);

        $table->addIndex(['verification_token'], [
            'name' => 'idx_verification_token',
        ]);

        $table->addIndex(['email_verified'], [
            'name' => 'idx_email_verified',
        ]);

        $table->addIndex(['verification_token_expires_at'], [
            'name' => 'idx_verification_token_expires_at',
        ]);

        $table->update();

        // Grandfather in existing users as verified
        $this->execute(
            "UPDATE users SET email_verified = true, email_verified_at = CURRENT_TIMESTAMP WHERE email_verified = false",
        );
    }

    /**
     * Migrate down - remove email verification columns
     */
    public function down(): void
    {
        $table = $this->table('users');

        $table->removeIndexByName('idx_verification_token');
        $table->removeIndexByName('idx_email_verified');
        $table->removeIndexByName('idx_verification_token_expires_at');

        $table->removeColumn('must_change_password');
        $table->removeColumn('pending_email');
        $table->removeColumn('verification_token_expires_at');
        $table->removeColumn('verification_token');
        $table->removeColumn('email_verified_at');
        $table->removeColumn('email_verified');

        $table->update();
    }
}
