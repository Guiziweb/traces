<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Aggregator;

final readonly class YearlyCounter
{
    /**
     * @param array<string, int> $byYear
     */
    public static function bump(int &$total, array &$byYear, string $year): void
    {
        ++$total;

        if (!isset($byYear[$year])) {
            $byYear[$year] = 0;
            krsort($byYear);
        }

        ++$byYear[$year];
    }

    /**
     * @param array<string, int> $byYear
     */
    public static function bumpFromDate(int &$total, array &$byYear, ?string $rawDate): void
    {
        $timestamp = ($rawDate !== null && $rawDate !== '') ? strtotime($rawDate) : false;

        if ($timestamp === false) {
            ++$total;

            return;
        }

        self::bump($total, $byYear, date('Y', $timestamp));
    }
}
