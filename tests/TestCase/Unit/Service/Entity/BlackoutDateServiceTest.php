<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\BlackoutDateService;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for BlackoutDateService
 */
class BlackoutDateServiceTest extends TestCase
{
    private BlackoutDateService $service;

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
        // Arrange
        /** @var \App\Model\Table\BlackoutDatesTable&MockObject $blackoutDatesTable */
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['newEntity', 'save']);

        $startDate = new DateTime('2025-12-23');
        $endDate = new DateTime('2025-12-27');

        $expectedData = [
            'name' => 'Christmas Week',
            'description' => 'Holiday closure',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => true,
        ];

        $blackoutDate = new Entity($expectedData);
        $blackoutDate->id = 1;

        // Configure mock to create and save blackout date
        $blackoutDatesTable->expects($this->once())
            ->method('newEntity')
            ->with($expectedData)
            ->willReturn($blackoutDate);

        $blackoutDatesTable->expects($this->once())
            ->method('save')
            ->with($blackoutDate)
            ->willReturn($blackoutDate);

        // Inject the mock into the locator
        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        // Act
        $result = $this->service->createBlackoutDate(
            name: 'Christmas Week',
            description: 'Holiday closure',
            startDate: $startDate,
            endDate: $endDate,
            isActive: true,
        );

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertEquals('Christmas Week', $result->name);
    }

    public function testCreateBlackoutDateThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\BlackoutDatesTable&MockObject $blackoutDatesTable */
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['newEntity', 'save']);

        $startDate = new DateTime('2025-01-01');
        $endDate = new DateTime('2025-01-05');

        $expectedData = [
            'name' => 'Test Blackout',
            'description' => null,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => true,
        ];

        $blackoutDate = new Entity($expectedData);

        // Configure mock to fail save
        $blackoutDatesTable->expects($this->once())
            ->method('newEntity')
            ->with($expectedData)
            ->willReturn($blackoutDate);

        $blackoutDatesTable->expects($this->once())
            ->method('save')
            ->with($blackoutDate)
            ->willReturn(false);

        // Inject the mock into the locator
        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create blackout date');

        // Act
        $this->service->createBlackoutDate(
            name: 'Test Blackout',
            description: null,
            startDate: $startDate,
            endDate: $endDate,
            isActive: true,
        );
    }

    public function testUpdateBlackoutDateSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\BlackoutDatesTable&MockObject $blackoutDatesTable */
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get', 'patchEntity', 'save']);

        $id = 1;
        $startDate = new DateTime('2025-02-01');
        $endDate = new DateTime('2025-02-10');

        $expectedPatchData = [
            'name' => 'Updated Name',
            'description' => 'Updated description',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => false,
        ];

        $existingBlackout = new Entity(['id' => $id, 'name' => 'Old Name']);
        $updatedBlackout = new Entity(['id' => $id, 'name' => 'Updated Name']);

        // Configure mock
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with($id)
            ->willReturn($existingBlackout);

        $blackoutDatesTable->expects($this->once())
            ->method('patchEntity')
            ->with($existingBlackout, $expectedPatchData)
            ->willReturn($updatedBlackout);

        $blackoutDatesTable->expects($this->once())
            ->method('save')
            ->with($updatedBlackout)
            ->willReturn($updatedBlackout);

        // Inject the mock into the locator
        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        // Act
        $result = $this->service->updateBlackoutDate(
            id: $id,
            name: 'Updated Name',
            description: 'Updated description',
            startDate: $startDate,
            endDate: $endDate,
            isActive: false,
        );

        // Assert
        $this->assertEquals('Updated Name', $result->name);
    }

    public function testUpdateBlackoutDateThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\BlackoutDatesTable&MockObject $blackoutDatesTable */
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get', 'patchEntity', 'save']);

        $id = 1;
        $startDate = new DateTime('2025-03-01');
        $endDate = new DateTime('2025-03-05');

        $expectedPatchData = [
            'name' => 'Updated Name',
            'description' => null,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => true,
        ];

        $blackoutDate = new Entity(['id' => $id, 'name' => 'Old Name']);

        // Configure mock to fail save
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with($id)
            ->willReturn($blackoutDate);

        $blackoutDatesTable->expects($this->once())
            ->method('patchEntity')
            ->with($blackoutDate, $expectedPatchData)
            ->willReturn($blackoutDate);

        $blackoutDatesTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        // Inject the mock into the locator
        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to update blackout date');

        // Act
        $this->service->updateBlackoutDate(
            id: $id,
            name: 'Updated Name',
            description: null,
            startDate: $startDate,
            endDate: $endDate,
            isActive: true,
        );
    }

    public function testDeleteBlackoutDateSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\BlackoutDatesTable&MockObject $blackoutDatesTable */
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get', 'delete']);

        $id = 1;
        $blackoutDate = new Entity(['id' => $id, 'name' => 'Test Blackout']);

        // Configure mock
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with($id)
            ->willReturn($blackoutDate);

        $blackoutDatesTable->expects($this->once())
            ->method('delete')
            ->with($blackoutDate)
            ->willReturn(true);

        // Inject the mock into the locator
        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        // Act
        $result = $this->service->deleteBlackoutDate($id);

        // Assert
        $this->assertTrue($result);
    }

    public function testDeleteBlackoutDateThrowsExceptionOnDeleteFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\BlackoutDatesTable&MockObject $blackoutDatesTable */
        $blackoutDatesTable = $this->getMockForModel('BlackoutDates', ['get', 'delete']);

        $id = 1;
        $blackoutDate = new Entity(['id' => $id, 'name' => 'Test Blackout']);

        // Configure mock to fail delete
        $blackoutDatesTable->expects($this->once())
            ->method('get')
            ->with($id)
            ->willReturn($blackoutDate);

        $blackoutDatesTable->expects($this->once())
            ->method('delete')
            ->with($blackoutDate)
            ->willReturn(false);

        // Inject the mock into the locator
        $this->getTableLocator()->set('BlackoutDates', $blackoutDatesTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to delete blackout date');

        // Act
        $this->service->deleteBlackoutDate($id);
    }
}
