<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorCollection;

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
     * @param array{reviews: Breakdown, issuesOpened: Breakdown, pullRequestsOpened: Breakdown} $activity
     */
    public function enrich(ContributorCollection $contributors, array $activity): ContributorCollection
    {
        [$reviews, $issues, $pullRequests] = [$activity['reviews'], $activity['issuesOpened'], $activity['pullRequestsOpened']];

        foreach ($contributors as $login => $contributor) {
            $contributor->reviews = $reviews->totals[$login] ?? 0;
            $contributor->reviewsByYear = $reviews->byYear[$login] ?? [];
            $contributor->reviewsByRepository = $reviews->repositoriesOf($login);
            $contributor->issuesOpened = $issues->totals[$login] ?? 0;
            $contributor->issuesOpenedByYear = $issues->byYear[$login] ?? [];
            $contributor->issuesOpenedByRepository = $issues->repositoriesOf($login);
            $contributor->pullRequestsOpened = $pullRequests->totals[$login] ?? 0;
            $contributor->pullRequestsOpenedByYear = $pullRequests->byYear[$login] ?? [];

            foreach ($contributor->categories as $name => $category) {
                $category->reviews = $reviews->categoriesOf($login)[$name] ?? 0;
                $category->issues = $issues->categoriesOf($login)[$name] ?? 0;
            }
        }

        return $contributors;
    }

    private static function categoryOf(?string $repository, Configuration $configuration): string
    {
        return $repository === null ? Configuration::FALLBACK_CATEGORY : $configuration->categoryOf($repository);
    }
}
