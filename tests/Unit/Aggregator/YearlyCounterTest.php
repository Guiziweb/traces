<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Aggregator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Aggregator\YearlyCounter;

#[CoversClass(YearlyCounter::class)]
final class YearlyCounterTest extends TestCase
{
    public function testItIncrementsTheTotalAndTheYear(): void
    {
        $total = 0;
        $byYear = [];

        YearlyCounter::bump($total, $byYear, '2026');
        YearlyCounter::bump($total, $byYear, '2026');

        self::assertSame(2, $total);
        self::assertSame(['2026' => 2], $byYear);
    }

    public function testItKeepsYearsSortedMostRecentFirst(): void
    {
        $total = 0;
        $byYear = [];

        YearlyCounter::bump($total, $byYear, '2024');
        YearlyCounter::bump($total, $byYear, '2026');
        YearlyCounter::bump($total, $byYear, '2025');

        // PHP casts numeric string keys to int
        self::assertSame([2026, 2025, 2024], array_keys($byYear));
    }

    public function testItDerivesTheYearFromADate(): void
    {
        $total = 0;
        $byYear = [];

        YearlyCounter::bumpFromDate($total, $byYear, '2026-03-14T10:00:00Z');

        self::assertSame(1, $total);
        self::assertSame(['2026' => 1], $byYear);
    }

    public function testAnUnparsableDateStillCountsButIsNotAttributedToAYear(): void
    {
        $total = 0;
        $byYear = [];

        YearlyCounter::bumpFromDate($total, $byYear, 'not a date');
        YearlyCounter::bumpFromDate($total, $byYear, null);
        YearlyCounter::bumpFromDate($total, $byYear, '');

        self::assertSame(3, $total);
        self::assertSame([], $byYear);
    }
}
