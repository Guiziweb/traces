<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class Counters
{
    public static function integer(mixed $value): int
    {
        return is_int($value) ? $value : 0;
    }

    /**
     * @return array<string, int>
     */
    public static function flat(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $counters = [];
        foreach ($value as $key => $count) {
            $counters[(string) $key] = self::integer($count);
        }

        return $counters;
    }

    /**
     * @return array<string, array<string, int>>
     */
    public static function nested(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $counters = [];
        foreach ($value as $key => $years) {
            $counters[(string) $key] = self::flat($years);
        }

        return $counters;
    }
}
