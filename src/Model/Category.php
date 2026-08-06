<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final class Category
{
    public int $total = 0;

    /** @var array<string, int> */
    public array $byYear = [];

    /** @var array<string, int> */
    public array $repositories = [];

    /** @var array<string, array<string, int>> */
    public array $repositoriesByYear = [];

    public int $reviews = 0;

    public int $issues = 0;

    /**
     * @param array<string, mixed> $stored
     */
    public static function fromArray(array $stored): self
    {
        $category = new self();
        $category->total = Counters::integer($stored['total'] ?? null);
        $category->byYear = Counters::flat($stored['byYear'] ?? null);
        $category->repositories = Counters::flat($stored['repositories'] ?? null);
        $category->repositoriesByYear = Counters::nested($stored['repositoriesByYear'] ?? null);
        $category->reviews = Counters::integer($stored['reviews'] ?? null);
        $category->issues = Counters::integer($stored['issues'] ?? null);

        return $category;
    }

    /**
     * @return array{total: int, byYear: array<string, int>, repositories: array<string, int>, repositoriesByYear: array<string, array<string, int>>, reviews: int, issues: int}
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'byYear' => $this->byYear,
            'repositories' => $this->repositories,
            'repositoriesByYear' => $this->repositoriesByYear,
            'reviews' => $this->reviews,
            'issues' => $this->issues,
        ];
    }
}
