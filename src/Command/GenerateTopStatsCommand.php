<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Storage\DataFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:topstats',
    description: 'Generate reviewers/issues/pull-requests leaderboards and enrich contributors_prs.json',
)]
class GenerateTopStatsCommand extends AbstractCommand
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $pullRequests = $this->store->read(DataFile::PullRequestsAll);
        $issues = $this->store->read(DataFile::Issues);
        $contributors = $this->store->read(DataFile::ContributorsPullRequests);

        $identities = $this->identityResolver->collect($pullRequests, $issues);
        $activity = $this->activityAggregator->aggregate($pullRequests, $issues, $this->configuration);

        $this->store->write(
            DataFile::ContributorsPullRequests,
            $this->activityAggregator->enrich($contributors, $activity),
        );

        foreach ([
            [DataFile::TopReviewers, 'reviews', 'reviewsByYear'],
            [DataFile::TopIssues, 'issuesOpened', 'issuesOpenedByYear'],
            [DataFile::TopPullRequests, 'pullRequestsOpened', 'pullRequestsOpenedByYear'],
        ] as [$file, $counts, $countsByYear]) {
            $this->store->write($file, $this->rankingBuilder->build(
                $activity[$counts],
                $activity[$countsByYear],
                $contributors,
                $identities,
                $this->configuration,
            ));
        }

        $this->output->writeLn(['', 'Top stats generated.']);

        return 0;
    }
}
