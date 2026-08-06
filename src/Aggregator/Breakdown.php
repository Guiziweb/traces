<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

final class Breakdown
{
    /** @var array<string, int> */
    public array $totals = [];

    /** @var array<string, array<string, int>> */
    public array $byYear = [];

    /** @var array<string, array<string, int>> */
    public array $byCategory = [];

    /** @var array<string, array<string, int>> */
    public array $byRepository = [];

    public function add(string $login, ?string $rawDate, string $category, ?string $repository): void
    {
        if (!isset($this->totals[$login])) {
            $this->totals[$login] = 0;
            $this->byYear[$login] = [];
        }

        YearlyCounter::bumpFromDate($this->totals[$login], $this->byYear[$login], $rawDate);

        $this->byCategory[$login][$category] = ($this->byCategory[$login][$category] ?? 0) + 1;

        if ($repository !== null) {
            $this->byRepository[$login][$repository] = ($this->byRepository[$login][$repository] ?? 0) + 1;
        }
    }

    /** @return array<string, int> */
    public function categoriesOf(string $login): array
    {
        return $this->byCategory[$login] ?? [];
    }

    /** @return array<string, int> */
    public function repositoriesOf(string $login): array
    {
        return $this->byRepository[$login] ?? [];
    }
}
