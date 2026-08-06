<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

use Guiziweb\Traces\Aggregator\YearlyCounter;

final class Contributor
{
    private const COMPUTED = [
        'contributions',
        'repositories',
        'repositoriesByYear',
        'categories',
        'mergedPullRequests',
        'mergedPullRequestsByYear',
        'reviews',
        'reviewsByYear',
        'reviewsByRepository',
        'issuesOpened',
        'issuesOpenedByYear',
        'issuesOpenedByRepository',
        'pullRequestsOpened',
        'pullRequestsOpenedByYear',
    ];

    public int $contributions = 0;

    /** @var array<string, int> */
    public array $repositories = [];

    /** @var array<string, array<string, int>> */
    public array $repositoriesByYear = [];

    /** @var array<string, Category> */
    public array $categories = [];

    public int $mergedPullRequests = 0;

    /** @var array<string, int> */
    public array $mergedPullRequestsByYear = [];

    public int $reviews = 0;

    /** @var array<string, int> */
    public array $reviewsByYear = [];

    /** @var array<string, int> */
    public array $reviewsByRepository = [];

    public int $issuesOpened = 0;

    /** @var array<string, int> */
    public array $issuesOpenedByYear = [];

    /** @var array<string, int> */
    public array $issuesOpenedByRepository = [];

    public int $pullRequestsOpened = 0;

    /** @var array<string, int> */
    public array $pullRequestsOpenedByYear = [];

    /**
     * @param array<string, scalar|null> $profile
     */
    public function __construct(public readonly array $profile)
    {
    }

    /**
     * @param array<array-key, mixed> $stored
     */
    public static function fromArray(array $stored): self
    {
        $profile = [];
        foreach (array_diff_key($stored, array_flip(self::COMPUTED)) as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $profile[(string) $key] = $value;
            }
        }

        $contributor = new self($profile);
        $contributor->contributions = Counters::integer($stored['contributions'] ?? null);
        $contributor->repositories = Counters::flat($stored['repositories'] ?? null);
        $contributor->repositoriesByYear = Counters::nested($stored['repositoriesByYear'] ?? null);
        $contributor->mergedPullRequests = Counters::integer($stored['mergedPullRequests'] ?? null);
        $contributor->mergedPullRequestsByYear = Counters::flat($stored['mergedPullRequestsByYear'] ?? null);
        $contributor->reviews = Counters::integer($stored['reviews'] ?? null);
        $contributor->reviewsByYear = Counters::flat($stored['reviewsByYear'] ?? null);
        $contributor->reviewsByRepository = Counters::flat($stored['reviewsByRepository'] ?? null);
        $contributor->issuesOpened = Counters::integer($stored['issuesOpened'] ?? null);
        $contributor->issuesOpenedByYear = Counters::flat($stored['issuesOpenedByYear'] ?? null);
        $contributor->issuesOpenedByRepository = Counters::flat($stored['issuesOpenedByRepository'] ?? null);
        $contributor->pullRequestsOpened = Counters::integer($stored['pullRequestsOpened'] ?? null);
        $contributor->pullRequestsOpenedByYear = Counters::flat($stored['pullRequestsOpenedByYear'] ?? null);

        $categories = $stored['categories'] ?? null;
        if (is_array($categories)) {
            foreach ($categories as $name => $counters) {
                $contributor->categories[(string) $name] = Category::fromArray(is_array($counters) ? $counters : []);
            }
        }

        return $contributor;
    }

    /**
     * @param array<string> $sections
     */
    public function openCategories(array $sections): void
    {
        foreach ($sections as $section) {
            $this->categories[$section] ??= new Category();
        }
    }

    public function addCommits(string $repository, string $section, int $commits): void
    {
        $this->contributions += $commits;
        $this->repositories[$repository] = $commits;

        $category = $this->category($section);
        $category->total += $commits;
        $category->repositories[$repository] = ($category->repositories[$repository] ?? 0) + $commits;
    }

    public function addMergedPullRequest(string $repository, string $section, string $year): void
    {
        YearlyCounter::bump($this->mergedPullRequests, $this->mergedPullRequestsByYear, $year);
        self::bumpRepository($this->repositories, $this->repositoriesByYear, $repository, $year);

        $category = $this->category($section);
        YearlyCounter::bump($category->total, $category->byYear, $year);
        self::bumpRepository($category->repositories, $category->repositoriesByYear, $repository, $year);
    }

    public function resetPullRequests(): void
    {
        $this->mergedPullRequests = 0;
        $this->mergedPullRequestsByYear = [];
        $this->repositories = [];
        $this->repositoriesByYear = [];

        foreach (array_keys($this->categories) as $section) {
            $this->categories[$section] = new Category();
        }
    }

    public function dropEmptyRepositories(): void
    {
        foreach ($this->categories as $category) {
            $category->repositories = array_filter(
                $category->repositories,
                static fn (int $commits): bool => $commits !== 0,
            );
        }
    }

    public function category(string $section): Category
    {
        return $this->categories[$section] ??= new Category();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->profile,
            'contributions' => $this->contributions,
            'repositories' => $this->repositories,
            'repositoriesByYear' => $this->repositoriesByYear,
            'categories' => array_map(
                static fn (Category $category): array => $category->toArray(),
                $this->categories,
            ),
            'mergedPullRequests' => $this->mergedPullRequests,
            'mergedPullRequestsByYear' => $this->mergedPullRequestsByYear,
            'reviews' => $this->reviews,
            'reviewsByYear' => $this->reviewsByYear,
            'reviewsByRepository' => $this->reviewsByRepository,
            'issuesOpened' => $this->issuesOpened,
            'issuesOpenedByYear' => $this->issuesOpenedByYear,
            'issuesOpenedByRepository' => $this->issuesOpenedByRepository,
            'pullRequestsOpened' => $this->pullRequestsOpened,
            'pullRequestsOpenedByYear' => $this->pullRequestsOpenedByYear,
        ];
    }

    /**
     * @param array<string, int>                $totals
     * @param array<string, array<string, int>> $byYear
     */
    private static function bumpRepository(array &$totals, array &$byYear, string $repository, string $year): void
    {
        $totals[$repository] ??= 0;
        $byYear[$repository] ??= [];

        YearlyCounter::bump($totals[$repository], $byYear[$repository], $year);
    }
}
