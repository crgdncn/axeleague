<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\BlackoutDateService;
use App\Test\Fixture\BlackoutDatesFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;
use Cake\I18n\DateTime;

class BlackoutDateServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        BlackoutDatesFixture::class,
    ];

    protected BlackoutDateService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new BlackoutDateService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testCreateBlackoutDateSuccessfully(): void
    {
        // Act
        $blackoutDate = $this->service->createBlackoutDate(
            name: 'Test Tournament',
            description: 'Annual axe throwing tournament',
            startDate: new DateTime('2025-07-15'),
            endDate: new DateTime('2025-07-17'),
            isActive: true,
        );

        // Assert
        $this->assertNotNull($blackoutDate->id);
        $this->assertEquals('Test Tournament', $blackoutDate->name);
        $this->assertEquals('Annual axe throwing tournament', $blackoutDate->description);
        $this->assertTrue($blackoutDate->is_active);
    }

    public function testUpdateBlackoutDateSuccessfully(): void
    {
        // Arrange
        $blackoutDate = $this->service->createBlackoutDate(
            name: 'Original Name',
            description: 'Original description',
            startDate: new DateTime('2025-08-01'),
            endDate: new DateTime('2025-08-02'),
            isActive: true,
        );

        // Act
        $updated = $this->service->updateBlackoutDate(
            id: $blackoutDate->id,
            name: 'Updated Name',
            description: 'Updated description',
            startDate: new DateTime('2025-08-10'),
            endDate: new DateTime('2025-08-15'),
            isActive: false,
        );

        // Assert
        $this->assertEquals('Updated Name', $updated->name);
        $this->assertEquals('Updated description', $updated->description);
        $this->assertFalse($updated->is_active);
        $this->assertEquals($blackoutDate->id, $updated->id);
    }

    public function testDeleteBlackoutDateSuccessfully(): void
    {
        // Arrange
        $blackoutDate = $this->service->createBlackoutDate(
            name: 'To Delete',
            description: null,
            startDate: new DateTime('2025-09-01'),
            endDate: new DateTime('2025-09-02'),
            isActive: true,
        );

        $blackoutDatesTable = $this->getTableLocator()->get('BlackoutDates');
        $this->assertTrue($blackoutDatesTable->exists(['id' => $blackoutDate->id]));

        // Act
        $result = $this->service->deleteBlackoutDate($blackoutDate->id);

        // Assert
        $this->assertTrue($result);
        $this->assertFalse($blackoutDatesTable->exists(['id' => $blackoutDate->id]));
    }

    public function testGetActiveBlackoutsReturnsOnlyActiveOnes(): void
    {
        // Act
        $activeBlackouts = $this->service->getActiveBlackouts();

        // Assert
        $this->assertCount(2, $activeBlackouts); // From fixture: Christmas Week and New Year
        foreach ($activeBlackouts as $blackout) {
            $this->assertTrue($blackout->is_active);
        }
    }

    public function testIsDateBlackedOutReturnsTrueForBlackoutDate(): void
    {
        // Arrange - Christmas Week: 2025-12-23 to 2025-12-27
        $date = new DateTime('2025-12-25'); // Christmas Day

        // Act
        $blackout = $this->service->isDateBlackedOut($date);

        // Assert
        $this->assertNotNull($blackout);
        $this->assertEquals('Christmas Week', $blackout->name);
    }

    public function testIsDateBlackedOutReturnsFalseForNonBlackoutDate(): void
    {
        // Arrange
        $date = new DateTime('2025-07-04'); // Not a blackout date

        // Act
        $blackout = $this->service->isDateBlackedOut($date);

        // Assert
        $this->assertNull($blackout);
    }

    public function testIsDateBlackedOutIgnoresInactiveBlackouts(): void
    {
        // Arrange - Inactive Blackout: 2025-06-01 to 2025-06-07
        $date = new DateTime('2025-06-05'); // Within inactive blackout range

        // Act
        $blackout = $this->service->isDateBlackedOut($date);

        // Assert
        $this->assertNull($blackout); // Should be null because blackout is inactive
    }

    public function testGetBlackoutsInRangeFindsOverlappingBlackouts(): void
    {
        // Arrange
        $start = new DateTime('2025-12-20');
        $end = new DateTime('2026-01-05');

        // Act - This range should include both Christmas Week and New Year
        $blackouts = $this->service->getBlackoutsInRange($start, $end);

        // Assert
        $this->assertCount(2, $blackouts);
        $names = array_map(fn($b) => $b->name, $blackouts);
        $this->assertContains('Christmas Week', $names);
        $this->assertContains('New Year', $names);
    }

    public function testGetBlackoutsInRangeExcludesInactiveBlackouts(): void
    {
        // Arrange
        $start = new DateTime('2025-05-01');
        $end = new DateTime('2025-06-30');

        // Act - Range includes inactive blackout (2025-06-01 to 2025-06-07)
        $blackouts = $this->service->getBlackoutsInRange($start, $end);

        // Assert
        $this->assertCount(0, $blackouts); // Should not include inactive blackout
    }

    public function testGetBlackoutsInRangeFindsBlackoutStartingInRange(): void
    {
        // Arrange - New blackout starting within range
        $this->service->createBlackoutDate(
            name: 'Summer Break',
            description: null,
            startDate: new DateTime('2025-08-15'),
            endDate: new DateTime('2025-08-22'),
            isActive: true,
        );

        $start = new DateTime('2025-08-01');
        $end = new DateTime('2025-08-20');

        // Act
        $blackouts = $this->service->getBlackoutsInRange($start, $end);

        // Assert
        $this->assertGreaterThanOrEqual(1, count($blackouts));
        $found = false;
        foreach ($blackouts as $blackout) {
            if ($blackout->name === 'Summer Break') {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found);
    }
}
