<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Counters;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Counters::class)]
final class CountersTest extends TestCase
{
    public function testAnythingButAnIntegerCountsAsZero(): void
    {
        self::assertSame(7, Counters::integer(7));
        self::assertSame(0, Counters::integer('7'));
        self::assertSame(0, Counters::integer(null));
    }

    public function testFlatCountersAreKeyedByString(): void
    {
        self::assertSame(['2026' => 3, '2025' => 0], Counters::flat(['2026' => 3, '2025' => '3']));
        self::assertSame([], Counters::flat('nope'));
    }

    public function testNestedCountersAreFlattenedOneLevelDown(): void
    {
        self::assertSame(
            ['Sylius' => ['2026' => 3], 'RefundPlugin' => []],
            Counters::nested(['Sylius' => ['2026' => 3], 'RefundPlugin' => 'nope']),
        );
        self::assertSame([], Counters::nested(null));
    }
}
