<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\MergedPullRequest;
use Guiziweb\Traces\Model\Newcomer;

final readonly class NewContributorsAggregator
{
    /**
     * @param iterable<MergedPullRequest> $pullRequests
     *
     * @return array<string, array<string, mixed>>
     */
    public function aggregate(
        iterable $pullRequests,
        ContributorCollection $contributors,
        Configuration $configuration,
        int $limit,
    ): array {
        $newcomers = [];

        foreach ($pullRequests as $pullRequest) {
            $login = $pullRequest->authorLogin;
            $contributor = $contributors->get($login);

            if ($contributor === null || $configuration->isExcluded($login)) {
                continue;
            }

            if (!isset($newcomers[$login])) {
                $newcomers[$login] = Newcomer::fromContributor($contributor, $pullRequest->mergedAt);

                continue;
            }

            if ($pullRequest->mergedAt < $newcomers[$login]->firstContributionAt) {
                $newcomers[$login]->firstContributionAt = $pullRequest->mergedAt;
            }
        }

        uasort(
            $newcomers,
            static fn (Newcomer $a, Newcomer $b): int => strcmp($b->firstContributionAt, $a->firstContributionAt),
        );

        return array_map(
            static fn (Newcomer $newcomer): array => $newcomer->toArray(),
            array_slice($newcomers, 0, $limit, true),
        );
    }
}
