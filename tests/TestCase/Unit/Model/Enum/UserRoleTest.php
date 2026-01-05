<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Enum;

use App\Model\Enum\UserRole;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for UserRole enum
 */
class UserRoleTest extends TestCase
{
    public function testEnumCasesExist(): void
    {
        $this->assertNotNull(UserRole::ADMIN);
        $this->assertNotNull(UserRole::LEAGUE_RUNNER);
        $this->assertNotNull(UserRole::PLAYER);
    }

    public function testEnumValues(): void
    {
        $this->assertEquals('admin', UserRole::ADMIN->value);
        $this->assertEquals('league_runner', UserRole::LEAGUE_RUNNER->value);
        $this->assertEquals('player', UserRole::PLAYER->value);
    }

    public function testLabelMethod(): void
    {
        $this->assertEquals('Administrator', UserRole::ADMIN->label());
        $this->assertEquals('League Runner', UserRole::LEAGUE_RUNNER->label());
        $this->assertEquals('Player', UserRole::PLAYER->label());
    }

    public function testValuesMethod(): void
    {
        $values = UserRole::values();

        $this->assertIsArray($values);
        $this->assertCount(3, $values);
        $this->assertContains('admin', $values);
        $this->assertContains('league_runner', $values);
        $this->assertContains('player', $values);
    }

    public function testOptionsMethod(): void
    {
        $options = UserRole::options();

        $this->assertIsArray($options);
        $this->assertCount(3, $options);
        $this->assertEquals('Administrator', $options['admin']);
        $this->assertEquals('League Runner', $options['league_runner']);
        $this->assertEquals('Player', $options['player']);
    }

    public function testIsAdminMethod(): void
    {
        $this->assertTrue(UserRole::ADMIN->isAdmin());
        $this->assertFalse(UserRole::LEAGUE_RUNNER->isAdmin());
        $this->assertFalse(UserRole::PLAYER->isAdmin());
    }

    public function testIsLeagueRunnerMethod(): void
    {
        $this->assertFalse(UserRole::ADMIN->isLeagueRunner());
        $this->assertTrue(UserRole::LEAGUE_RUNNER->isLeagueRunner());
        $this->assertFalse(UserRole::PLAYER->isLeagueRunner());
    }

    public function testIsPlayerMethod(): void
    {
        $this->assertFalse(UserRole::ADMIN->isPlayer());
        $this->assertFalse(UserRole::LEAGUE_RUNNER->isPlayer());
        $this->assertTrue(UserRole::PLAYER->isPlayer());
    }

    public function testHasAdminPrivilegesMethod(): void
    {
        $this->assertTrue(UserRole::ADMIN->hasAdminPrivileges());
        $this->assertFalse(UserRole::LEAGUE_RUNNER->hasAdminPrivileges());
        $this->assertFalse(UserRole::PLAYER->hasAdminPrivileges());
    }

    public function testCanManageMatchesMethod(): void
    {
        $this->assertTrue(UserRole::ADMIN->canManageMatches());
        $this->assertTrue(UserRole::LEAGUE_RUNNER->canManageMatches());
        $this->assertFalse(UserRole::PLAYER->canManageMatches());
    }
}
