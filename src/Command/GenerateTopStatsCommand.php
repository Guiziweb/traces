<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Aggregator\ActivityAggregator;
use Guiziweb\Traces\Aggregator\IdentityResolver;
use Guiziweb\Traces\Aggregator\RankingBuilder;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\Issue;
use Guiziweb\Traces\Model\ReviewedPullRequest;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:topstats',
    description: 'Generate reviewers/issues/pull-requests leaderboards and enrich contributors_prs.json',
)]
final class GenerateTopStatsCommand extends AbstractCommand
{
    public function __construct(
        private readonly ActivityAggregator $activityAggregator,
        private readonly IdentityResolver $identityResolver,
        private readonly RankingBuilder $rankingBuilder,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pullRequests = array_map(
            ReviewedPullRequest::fromStored(...),
            $this->store->readEntries(DataFile::PullRequestsAll),
        );
        $issues = array_map(Issue::fromStored(...), $this->store->readEntries(DataFile::Issues));
        $contributors = $this->store->read(DataFile::ContributorsPullRequests);

        $identities = $this->identityResolver->collect($pullRequests, $issues);
        $activity = $this->activityAggregator->aggregate($pullRequests, $issues, $this->configuration);

        $enriched = $this->activityAggregator->enrich(ContributorCollection::fromArray($contributors), $activity);

        $this->store->write(DataFile::ContributorsPullRequests, $enriched->toArray());

        foreach ([
            [DataFile::TopReviewers, 'reviews'],
            [DataFile::TopIssues, 'issuesOpened'],
            [DataFile::TopPullRequests, 'pullRequestsOpened'],
        ] as [$file, $metric]) {
            $breakdown = $activity[$metric];

            $this->store->write($file, $this->rankingBuilder->build(
                $breakdown->totals,
                $breakdown->byYear,
                $contributors,
                $identities,
                $this->configuration,
            ));
        }

        return $this->done('Top stats generated');
    }
}
