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
     * @return array{reviews: Breakdown, issuesOpened: Breakdown, pullRequestsOpened: Breakdown}
     */
    public function aggregate(array $pullRequests, array $issues, Configuration $configuration): array
    {
        $reviews = new Breakdown();
        $issuesOpened = new Breakdown();
        $pullRequestsOpened = new Breakdown();

        foreach ($pullRequests as $pullRequest) {
            $author = $pullRequest['login'] ?? null;
            $repository = $pullRequest['repository'] ?? null;
            $category = self::categoryOf($repository, $configuration);

            if ($author !== null) {
                $pullRequestsOpened->add($author, $pullRequest['createdAt'] ?? null, $category, $repository);
            }

            foreach ($pullRequest['reviewers'] ?? [] as $reviewer) {
                if ($reviewer['login'] === $author) {
                    continue;
                }

                $reviews->add($reviewer['login'], $reviewer['submittedAt'] ?? null, $category, $repository);
            }
        }

        foreach ($issues as $issue) {
            $author = $issue['login'] ?? null;

            if ($author === null) {
                continue;
            }

            $repository = $issue['repository'] ?? null;

            $issuesOpened->add($author, $issue['createdAt'] ?? null, self::categoryOf($repository, $configuration), $repository);
        }

        return [
            'reviews' => $reviews,
            'issuesOpened' => $issuesOpened,
            'pullRequestsOpened' => $pullRequestsOpened,
        ];
    }

    /**
     * @param array<string, mixed>                                                        $contributors
     * @param array{reviews: Breakdown, issuesOpened: Breakdown, pullRequestsOpened: Breakdown} $activity
     *
     * @return array<string, mixed>
     */
    public function enrich(array $contributors, array $activity): array
    {
        [$reviews, $issues, $pullRequests] = [$activity['reviews'], $activity['issuesOpened'], $activity['pullRequestsOpened']];

        foreach ($contributors as $login => $entry) {
            if (!is_array($entry) || !isset($entry['login'])) {
                continue;
            }

            $contributors[$login]['reviews'] = $reviews->totals[$login] ?? 0;
            $contributors[$login]['reviewsByYear'] = $reviews->byYear[$login] ?? [];
            $contributors[$login]['reviewsByRepository'] = $reviews->repositoriesOf($login);
            $contributors[$login]['issuesOpened'] = $issues->totals[$login] ?? 0;
            $contributors[$login]['issuesOpenedByYear'] = $issues->byYear[$login] ?? [];
            $contributors[$login]['issuesOpenedByRepository'] = $issues->repositoriesOf($login);
            $contributors[$login]['pullRequestsOpened'] = $pullRequests->totals[$login] ?? 0;
            $contributors[$login]['pullRequestsOpenedByYear'] = $pullRequests->byYear[$login] ?? [];

            /** @var array<string, array<string, mixed>> $categories */
            $categories = $contributors[$login]['categories'] ?? [];

            foreach ($categories as $category => $counters) {
                $counters['reviews'] = $reviews->categoriesOf($login)[$category] ?? 0;
                $counters['issues'] = $issues->categoriesOf($login)[$category] ?? 0;
                $categories[$category] = $counters;
            }

            $contributors[$login]['categories'] = $categories;
        }

        return $contributors;
    }

    private static function categoryOf(?string $repository, Configuration $configuration): string
    {
        return $repository === null ? Configuration::FALLBACK_CATEGORY : $configuration->categoryOf($repository);
    }
}
