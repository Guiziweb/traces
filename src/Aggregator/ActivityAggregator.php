<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;

final readonly class ActivityAggregator
{
    /**
     * @param array<array{login?: string|null, repository?: string|null, createdAt?: string|null, reviewers?: array<array{login: string, submittedAt?: string|null}>}> $pullRequests
     * @param array<array{login?: string|null, repository?: string|null, createdAt?: string|null}>                                                                     $issues
     *
     * @return array{reviews: array<string,int>, reviewsByYear: array<string,array<string,int>>, reviewsByCategory: array<string,array<string,int>>, issuesOpened: array<string,int>, issuesOpenedByYear: array<string,array<string,int>>, issuesOpenedByCategory: array<string,array<string,int>>, pullRequestsOpened: array<string,int>, pullRequestsOpenedByYear: array<string,array<string,int>>}
     */
    public function aggregate(array $pullRequests, array $issues, Configuration $configuration): array
    {
        $reviews = [];
        $reviewsByYear = [];
        $reviewsByCategory = [];
        $pullRequestsOpened = [];
        $pullRequestsOpenedByYear = [];
        $issuesOpened = [];
        $issuesOpenedByYear = [];
        $issuesOpenedByCategory = [];

        foreach ($pullRequests as $pullRequest) {
            $author = $pullRequest['login'] ?? null;
            $category = self::categoryOf($pullRequest, $configuration);

            if ($author !== null) {
                self::count($pullRequestsOpened, $pullRequestsOpenedByYear, $author, $pullRequest['createdAt'] ?? null);
            }

            foreach ($pullRequest['reviewers'] ?? [] as $reviewer) {
                if ($reviewer['login'] === $author) {
                    continue;
                }

                self::count($reviews, $reviewsByYear, $reviewer['login'], $reviewer['submittedAt'] ?? null);
                self::countCategory($reviewsByCategory, $reviewer['login'], $category);
            }
        }

        foreach ($issues as $issue) {
            $author = $issue['login'] ?? null;

            if ($author === null) {
                continue;
            }

            self::count($issuesOpened, $issuesOpenedByYear, $author, $issue['createdAt'] ?? null);
            self::countCategory($issuesOpenedByCategory, $author, self::categoryOf($issue, $configuration));
        }

        return [
            'reviews' => $reviews,
            'reviewsByYear' => $reviewsByYear,
            'reviewsByCategory' => $reviewsByCategory,
            'issuesOpened' => $issuesOpened,
            'issuesOpenedByYear' => $issuesOpenedByYear,
            'issuesOpenedByCategory' => $issuesOpenedByCategory,
            'pullRequestsOpened' => $pullRequestsOpened,
            'pullRequestsOpenedByYear' => $pullRequestsOpenedByYear,
        ];
    }

    /**
     * @param array<string, mixed>                                                                                                                                                                                                                                                                                                                                                    $contributors
     * @param array{reviews: array<string,int>, reviewsByYear: array<string,array<string,int>>, reviewsByCategory: array<string,array<string,int>>, issuesOpened: array<string,int>, issuesOpenedByYear: array<string,array<string,int>>, issuesOpenedByCategory: array<string,array<string,int>>, pullRequestsOpened: array<string,int>, pullRequestsOpenedByYear: array<string,array<string,int>>} $activity
     *
     * @return array<string, mixed>
     */
    public function enrich(array $contributors, array $activity): array
    {
        foreach ($contributors as $login => $entry) {
            if (!is_array($entry) || !isset($entry['login'])) {
                continue;
            }

            $contributors[$login]['reviews'] = $activity['reviews'][$login] ?? 0;
            $contributors[$login]['reviewsByYear'] = $activity['reviewsByYear'][$login] ?? [];
            $contributors[$login]['issuesOpened'] = $activity['issuesOpened'][$login] ?? 0;
            $contributors[$login]['issuesOpenedByYear'] = $activity['issuesOpenedByYear'][$login] ?? [];
            $contributors[$login]['pullRequestsOpened'] = $activity['pullRequestsOpened'][$login] ?? 0;
            $contributors[$login]['pullRequestsOpenedByYear'] = $activity['pullRequestsOpenedByYear'][$login] ?? [];

            /** @var array<string, array<string, mixed>> $categories */
            $categories = $contributors[$login]['categories'] ?? [];

            foreach ($categories as $category => $counters) {
                $counters['reviews'] = $activity['reviewsByCategory'][$login][$category] ?? 0;
                $counters['issues'] = $activity['issuesOpenedByCategory'][$login][$category] ?? 0;
                $categories[$category] = $counters;
            }

            $contributors[$login]['categories'] = $categories;
        }

        return $contributors;
    }

    /**
     * @param array{repository?: string|null} $item
     */
    private static function categoryOf(array $item, Configuration $configuration): string
    {
        $repository = $item['repository'] ?? null;

        return $repository === null ? Configuration::FALLBACK_CATEGORY : $configuration->categoryOf($repository);
    }

    /**
     * @param array<string, int>                $totals
     * @param array<string, array<string, int>> $byYear
     */
    private static function count(array &$totals, array &$byYear, string $login, ?string $rawDate): void
    {
        if (!isset($totals[$login])) {
            $totals[$login] = 0;
            $byYear[$login] = [];
        }

        YearlyCounter::bumpFromDate($totals[$login], $byYear[$login], $rawDate);
    }

    /**
     * @param array<string, array<string, int>> $byCategory
     */
    private static function countCategory(array &$byCategory, string $login, string $category): void
    {
        $byCategory[$login][$category] = ($byCategory[$login][$category] ?? 0) + 1;
    }
}
