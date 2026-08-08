<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\Contributor;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\MergedPullRequest;
use Symfony\Component\Clock\ClockInterface;

final readonly class ContributorAggregator
{
    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @param iterable<MergedPullRequest> $pullRequests
     */
    public function aggregate(
        ContributorCollection $contributors,
        iterable $pullRequests,
        Configuration $configuration,
    ): ContributorCollection {
        $sections = [...array_keys($configuration->repositoryCategories), Configuration::FALLBACK_CATEGORY];

        foreach ($contributors as $contributor) {
            $contributor->resetPullRequests();
            $contributor->openCategories($sections);
        }

        foreach ($pullRequests as $pullRequest) {
            $contributors->get($pullRequest->authorLogin)?->addMergedPullRequest(
                $pullRequest->repository,
                $configuration->categoryOf($pullRequest->repository),
                $pullRequest->year,
            );
        }

        $contributors->filter(static fn (Contributor $contributor): bool => $contributor->mergedPullRequests > 0);
        $contributors->sortByDesc(static fn (Contributor $contributor): int => $contributor->mergedPullRequests);
        $contributors->organization = $configuration->organization;
        $contributors->updatedAt = $this->clock->now()->format(\DATE_ATOM);

        return $contributors;
    }
}
