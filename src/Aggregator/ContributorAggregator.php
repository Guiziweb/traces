<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\MergedPullRequest;

final readonly class ContributorAggregator
{
    /**
     * @param array<string, array<string, mixed>|string> $contributors
     * @param iterable<MergedPullRequest>                $pullRequests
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

            YearlyCounter::bump(
                $contributors[$login]['mergedPullRequests'],
                $contributors[$login]['mergedPullRequestsByYear'],
                $year,
            );

            self::bumpRepository($contributors[$login], $repository, $year);

            $category = &$contributors[$login]['categories'][$section];
            YearlyCounter::bump($category['total'], $category['byYear'], $year);
            self::bumpRepository($category, $repository, $year);
            unset($category);
        }

        return $this->rank($contributors);
    }

    /**
     * @param array<string, array<string, mixed>|string> $contributors
     *
     * @return array<string, array<string, mixed>>
     */
    private function reset(array $contributors, Configuration $configuration): array
    {
        $contributors = array_filter($contributors, is_array(...));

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

        YearlyCounter::bump($holder['repositories'][$repository], $holder['repositoriesByYear'][$repository], $year);
    }
}
