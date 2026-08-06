<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\Contributor;
use Guiziweb\Traces\Model\ContributorCollection;
use Symfony\Component\Clock\ClockInterface;

final readonly class CommitsAggregator
{
    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @param array<string, scalar|null> $profile
     */
    public function initialise(array $profile, Configuration $configuration): Contributor
    {
        $contributor = new Contributor($profile);
        $contributor->openCategories([
            ...array_keys($configuration->repositoryCategories),
            Configuration::FALLBACK_CATEGORY,
        ]);

        foreach ($configuration->repositoryCategories as $section => $repositories) {
            foreach ($repositories as $repository) {
                $contributor->category($section)->repositories[$repository] = 0;
            }
        }

        return $contributor;
    }

    public function finalise(ContributorCollection $contributors): ContributorCollection
    {
        $contributors->sortByDesc(static fn (Contributor $contributor): int => $contributor->contributions);

        foreach ($contributors as $contributor) {
            $contributor->dropEmptyRepositories();
        }

        $contributors->updatedAt = $this->clock->now()->format(\DATE_ATOM);

        return $contributors;
    }
}
