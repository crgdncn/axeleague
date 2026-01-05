<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Enum;

use App\Model\Enum\LeagueStatus;
use Cake\TestSuite\TestCase;
use ValueError;

/**
 * Unit tests for LeagueStatus enum
 */
class LeagueStatusTest extends TestCase
{
    // ========== Enum Cases ==========

    public function testEnumCasesExist(): void
    {
        // Assert all expected cases exist
        $this->assertTrue(enum_exists(LeagueStatus::class));
        $this->assertCount(3, LeagueStatus::cases());
    }

    public function testUpcomingCase(): void
    {
        $status = LeagueStatus::UPCOMING;

        $this->assertInstanceOf(LeagueStatus::class, $status);
        $this->assertEquals('upcoming', $status->value);
    }

    public function testActiveCase(): void
    {
        $status = LeagueStatus::ACTIVE;

        $this->assertInstanceOf(LeagueStatus::class, $status);
        $this->assertEquals('active', $status->value);
    }

    public function testCompletedCase(): void
    {
        $status = LeagueStatus::COMPLETED;

        $this->assertInstanceOf(LeagueStatus::class, $status);
        $this->assertEquals('completed', $status->value);
    }

    // ========== Label Method ==========

    public function testLabelForUpcoming(): void
    {
        $this->assertEquals('Upcoming', LeagueStatus::UPCOMING->label());
    }

    public function testLabelForActive(): void
    {
        $this->assertEquals('Active', LeagueStatus::ACTIVE->label());
    }

    public function testLabelForCompleted(): void
    {
        $this->assertEquals('Completed', LeagueStatus::COMPLETED->label());
    }

    // ========== Values Method ==========

    public function testValuesReturnsAllEnumValues(): void
    {
        $values = LeagueStatus::values();

        $this->assertIsArray($values);
        $this->assertCount(3, $values);
        $this->assertContains('upcoming', $values);
        $this->assertContains('active', $values);
        $this->assertContains('completed', $values);
    }

    public function testValuesReturnsStringsNotEnums(): void
    {
        $values = LeagueStatus::values();

        foreach ($values as $value) {
            $this->assertIsString($value);
        }
    }

    // ========== Options Method ==========

    public function testOptionsReturnsValueLabelMapping(): void
    {
        $options = LeagueStatus::options();

        $this->assertIsArray($options);
        $this->assertCount(3, $options);

        $this->assertArrayHasKey('upcoming', $options);
        $this->assertArrayHasKey('active', $options);
        $this->assertArrayHasKey('completed', $options);

        $this->assertEquals('Upcoming', $options['upcoming']);
        $this->assertEquals('Active', $options['active']);
        $this->assertEquals('Completed', $options['completed']);
    }

    // ========== from() Method ==========

    public function testFromWithValidStringReturnsEnum(): void
    {
        $status = LeagueStatus::from('upcoming');

        $this->assertInstanceOf(LeagueStatus::class, $status);
        $this->assertEquals(LeagueStatus::UPCOMING, $status);
    }

    public function testFromWithAllValidStrings(): void
    {
        $this->assertEquals(LeagueStatus::UPCOMING, LeagueStatus::from('upcoming'));
        $this->assertEquals(LeagueStatus::ACTIVE, LeagueStatus::from('active'));
        $this->assertEquals(LeagueStatus::COMPLETED, LeagueStatus::from('completed'));
    }

    public function testFromWithInvalidStringThrowsValueError(): void
    {
        $this->expectException(ValueError::class);

        LeagueStatus::from('invalid');
    }

    // ========== tryFrom() Method ==========

    public function testTryFromWithValidStringReturnsEnum(): void
    {
        $status = LeagueStatus::tryFrom('upcoming');

        $this->assertInstanceOf(LeagueStatus::class, $status);
        $this->assertEquals(LeagueStatus::UPCOMING, $status);
    }

    public function testTryFromWithAllValidStrings(): void
    {
        $this->assertEquals(LeagueStatus::UPCOMING, LeagueStatus::tryFrom('upcoming'));
        $this->assertEquals(LeagueStatus::ACTIVE, LeagueStatus::tryFrom('active'));
        $this->assertEquals(LeagueStatus::COMPLETED, LeagueStatus::tryFrom('completed'));
    }

    public function testTryFromWithInvalidStringReturnsNull(): void
    {
        $result = LeagueStatus::tryFrom('invalid');

        $this->assertNull($result);
    }

    public function testTryFromWithEmptyStringReturnsNull(): void
    {
        $result = LeagueStatus::tryFrom('');

        $this->assertNull($result);
    }

    // ========== Enum Comparison ==========

    public function testEnumCasesAreComparable(): void
    {
        $upcoming1 = LeagueStatus::UPCOMING;
        $upcoming2 = LeagueStatus::from('upcoming');
        $active = LeagueStatus::ACTIVE;

        $this->assertTrue($upcoming1 === $upcoming2);
        $this->assertFalse($upcoming1 === $active);
    }

    // ========== Match Expression Compatibility ==========

    public function testEnumWorksInMatchExpression(): void
    {
        $testCases = [
            ['status' => LeagueStatus::UPCOMING, 'expected' => 'not started'],
            ['status' => LeagueStatus::ACTIVE, 'expected' => 'in progress'],
            ['status' => LeagueStatus::COMPLETED, 'expected' => 'finished'],
        ];

        foreach ($testCases as $testCase) {
            $result = match ($testCase['status']) {
                LeagueStatus::UPCOMING => 'not started',
                LeagueStatus::ACTIVE => 'in progress',
                LeagueStatus::COMPLETED => 'finished',
            };

            $this->assertEquals($testCase['expected'], $result);
        }
    }
}
