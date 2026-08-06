<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\Breakdown;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Breakdown::class)]
final class BreakdownTest extends TestCase
{
    public function testItCountsPerLoginYearCategoryAndRepository(): void
    {
        $breakdown = new Breakdown();
        $breakdown->add('gsadee', '2026-01-05T10:00:00Z', 'core', 'Sylius');
        $breakdown->add('gsadee', '2025-06-01T10:00:00Z', 'core', 'Sylius');
        $breakdown->add('gsadee', '2026-02-01T10:00:00Z', 'plugins', 'RefundPlugin');

        self::assertSame(3, $breakdown->totals['gsadee']);
        self::assertSame(['2026' => 2, '2025' => 1], $breakdown->byYear['gsadee']);
        self::assertSame(['core' => 2, 'plugins' => 1], $breakdown->categoriesOf('gsadee'));
        self::assertSame(['Sylius' => 2, 'RefundPlugin' => 1], $breakdown->repositoriesOf('gsadee'));
    }

    public function testItKeepsEveryLoginApart(): void
    {
        $breakdown = new Breakdown();
        $breakdown->add('gsadee', '2026-01-05T10:00:00Z', 'core', 'Sylius');
        $breakdown->add('pamil', '2026-01-05T10:00:00Z', 'core', 'Sylius');

        self::assertSame(['gsadee' => 1, 'pamil' => 1], $breakdown->totals);
    }

    public function testAnItemWithoutARepositoryStillCounts(): void
    {
        $breakdown = new Breakdown();
        $breakdown->add('gsadee', '2026-01-05T10:00:00Z', 'others', null);

        self::assertSame(1, $breakdown->totals['gsadee']);
        self::assertSame(['others' => 1], $breakdown->categoriesOf('gsadee'));
        self::assertSame([], $breakdown->repositoriesOf('gsadee'));
    }

    public function testAnUnparsableDateCountsWithoutAYear(): void
    {
        $breakdown = new Breakdown();
        $breakdown->add('gsadee', null, 'core', 'Sylius');

        self::assertSame(1, $breakdown->totals['gsadee']);
        self::assertSame([], $breakdown->byYear['gsadee']);
    }

    public function testAnUnknownLoginHasNothing(): void
    {
        $breakdown = new Breakdown();

        self::assertSame([], $breakdown->categoriesOf('stranger'));
        self::assertSame([], $breakdown->repositoriesOf('stranger'));
    }
}
