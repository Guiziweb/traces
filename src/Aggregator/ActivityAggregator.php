<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\Issue;
use Guiziweb\Traces\Model\ReviewedPullRequest;

final readonly class ActivityAggregator
{
    /**
     * @param iterable<ReviewedPullRequest> $pullRequests
     * @param iterable<Issue>               $issues
     *
     * @return array{reviews: Breakdown, issuesOpened: Breakdown, pullRequestsOpened: Breakdown}
     */
    public function aggregate(iterable $pullRequests, iterable $issues, Configuration $configuration): array
    {
        $reviews = new Breakdown();
        $issuesOpened = new Breakdown();
        $pullRequestsOpened = new Breakdown();

        foreach ($pullRequests as $pullRequest) {
            $author = $pullRequest->author->login;
            $repository = $pullRequest->repository;
            $category = $configuration->categoryOf($repository);

            if ($author !== null) {
                $pullRequestsOpened->add($author, $pullRequest->createdAt, $category, $repository);
            }

            foreach ($pullRequest->reviews as $review) {
                if ($review->reviewer->login === null || $review->reviewer->login === $author) {
                    continue;
                }

                $reviews->add($review->reviewer->login, $review->submittedAt, $category, $repository);
            }
        }

        foreach ($issues as $issue) {
            if ($issue->author->login === null) {
                continue;
            }

            $issuesOpened->add(
                $issue->author->login,
                $issue->createdAt,
                $configuration->categoryOf($issue->repository),
                $issue->repository,
            );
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

        foreach ($contributors as $key => $contributor) {
            $login = (string) $key;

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
}
