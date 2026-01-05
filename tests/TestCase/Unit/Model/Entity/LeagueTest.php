<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\League;
use App\Model\Entity\Registration;
use Cake\TestSuite\TestCase;

class LeagueTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $league = new League([
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'is_marathon' => true,
            'cost' => 50.00,
            'max_players' => 16,
            'enrolled_players' => 0,
        ]);

        $this->assertEquals('Summer League', $league->name);
        $this->assertEquals(1, $league->ruleset_id);
        $this->assertEquals('Monday', $league->day_of_week);
        $this->assertEquals(8, $league->duration);
        $this->assertTrue($league->is_marathon);
    }

    public function testEnrolledPlayersWithRegistrationsArray(): void
    {
        // Arrange - Create league with registrations loaded
        $league = new League(['id' => 1, 'name' => 'Test League']);

        $approvedReg1 = new Registration(['id' => 1, 'status' => 'approved']);
        $approvedReg2 = new Registration(['id' => 2, 'status' => 'approved']);
        $pendingReg = new Registration(['id' => 3, 'status' => 'pending']);
        $rejectedReg = new Registration(['id' => 4, 'status' => 'rejected']);

        $league->registrations = [$approvedReg1, $approvedReg2, $pendingReg, $rejectedReg];

        // Act - Access the virtual field
        $enrolledPlayers = $league->enrolled_players;

        // Assert - Should count only approved registrations
        $this->assertEquals(2, $enrolledPlayers);
    }

    public function testEnrolledPlayersWithDatabaseField(): void
    {
        // Arrange - Create league with database field set (simulating a query result)
        $league = new League(['id' => 1, 'name' => 'Test League']);

        // Simulate database field being set (as would happen in a query with aggregated data)
        $league->set('enrolled_players', 5, ['setter' => false]);

        // Act - Access the virtual field
        $enrolledPlayers = $league->enrolled_players;

        // Assert - Should return the database field value
        $this->assertEquals(5, $enrolledPlayers);
    }

    public function testEnrolledPlayersDefaultCase(): void
    {
        // Arrange - Create league with no registrations and no database field
        $league = new League(['id' => 1, 'name' => 'Test League']);

        // Don't set registrations or enrolled_players database field

        // Act - Access the virtual field
        $enrolledPlayers = $league->enrolled_players;

        // Assert - Should return 0 as default (covers line 52)
        $this->assertEquals(0, $enrolledPlayers);
    }

    public function testEnrolledPlayersWithEmptyRegistrationsArray(): void
    {
        // Arrange - Create league with empty registrations array
        $league = new League(['id' => 1, 'name' => 'Test League']);
        $league->registrations = [];

        // Act - Access the virtual field
        $enrolledPlayers = $league->enrolled_players;

        // Assert - Should return 0
        $this->assertEquals(0, $enrolledPlayers);
    }

    public function testEnrolledPlayersWithNoApprovedRegistrations(): void
    {
        // Arrange - Create league with only non-approved registrations
        $league = new League(['id' => 1, 'name' => 'Test League']);

        $pendingReg1 = new Registration(['id' => 1, 'status' => 'pending']);
        $pendingReg2 = new Registration(['id' => 2, 'status' => 'pending']);
        $rejectedReg = new Registration(['id' => 3, 'status' => 'rejected']);

        $league->registrations = [$pendingReg1, $pendingReg2, $rejectedReg];

        // Act - Access the virtual field
        $enrolledPlayers = $league->enrolled_players;

        // Assert - Should return 0 since no approved registrations
        $this->assertEquals(0, $enrolledPlayers);
    }

}
