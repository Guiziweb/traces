<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Aggregator;

use PrestaShop\Traces\Config\Configuration;
use PrestaShop\Traces\Model\MergedPullRequest;

final readonly class ContributorAggregator
{
    /**
     * @param array<string, array<string, mixed>> $contributors keyed by GitHub login
     * @param iterable<MergedPullRequest>         $pullRequests
     *
     * @return array<string, array<string, mixed>>
     */
    public function aggregate(array $contributors, iterable $pullRequests, Configuration $configuration): array
    {
        $contributors = $this->reset($contributors, $configuration);

        foreach ($pullRequests as $pullRequest) {
            $login = $pullRequest->authorLogin;

            if (!isset($contributors[$login])) {
                continue;
            }

            $repository = $pullRequest->repository;
            $year = $pullRequest->year;
            $section = $configuration->categoryOf($repository);

            self::bumpPair(
                $contributors[$login]['mergedPullRequests'],
                $contributors[$login]['mergedPullRequestsByYear'],
                $year,
            );

            self::bumpRepository($contributors[$login], $repository, $year);

            $category = &$contributors[$login]['categories'][$section];
            self::bumpPair($category['total'], $category['byYear'], $year);
            self::bumpRepository($category, $repository, $year);
            unset($category);
        }

        return $this->rank($contributors);
    }

    /**
     * @param array<string, array<string, mixed>> $contributors
     *
     * @return array<string, array<string, mixed>>
     */
    private function reset(array $contributors, Configuration $configuration): array
    {
        unset($contributors['updatedAt']);

        $sections = array_keys($configuration->repositoryCategories);

        if (!in_array(Configuration::FALLBACK_CATEGORY, $sections, true)) {
            $sections[] = Configuration::FALLBACK_CATEGORY;
        }

        foreach ($contributors as $login => $contributor) {
            $contributors[$login]['mergedPullRequests'] = 0;
            $contributors[$login]['mergedPullRequestsByYear'] = [];

            foreach ($sections as $section) {
                $contributors[$login]['categories'][$section] = [
                    'total' => 0,
                    'byYear' => [],
                    'repositories' => [],
                    'repositoriesByYear' => [],
                ];
            }

            $contributors[$login]['repositories'] = [];
            $contributors[$login]['repositoriesByYear'] = [];
        }

        return $contributors;
    }

    /**
     * @param array<string, array<string, mixed>> $contributors
     *
     * @return array<string, array<string, mixed>>
     */
    private function rank(array $contributors): array
    {
        $contributors = array_filter($contributors, fn (array $c): bool => $c['mergedPullRequests'] > 0);

        uasort($contributors, fn (array $a, array $b): int => $b['mergedPullRequests'] <=> $a['mergedPullRequests']);

        return $contributors;
    }

    /**
     * @param array<string, mixed> $holder
     */
    private static function bumpRepository(array &$holder, string $repository, string $year): void
    {
        if (!array_key_exists($repository, $holder['repositories'])) {
            $holder['repositories'][$repository] = 0;
            $holder['repositoriesByYear'][$repository] = [];
        }

        self::bumpPair($holder['repositories'][$repository], $holder['repositoriesByYear'][$repository], $year);
    }

    /**
     * Increments a scalar counter AND its parallel year map (additive-strict pattern).
     *
     * @param array<string, int> $byYear
     */
    private static function bumpPair(int &$scalar, array &$byYear, string $year): void
    {
        ++$scalar;

        if (!isset($byYear[$year])) {
            $byYear[$year] = 0;
            krsort($byYear);
        }

        ++$byYear[$year];
    }
}
