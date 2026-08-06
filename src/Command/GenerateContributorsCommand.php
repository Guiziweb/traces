<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use DateTimeImmutable;
use Guiziweb\Traces\Aggregator\ContributorAggregator;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\MergedPullRequestMapper;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:contributors',
    description: 'Generate contributors statistics from merged PRs',
)]
class GenerateContributorsCommand extends AbstractCommand
{
    public function __construct(
        private readonly MergedPullRequestMapper $mapper,
        private readonly ContributorAggregator $aggregator,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $stored = $this->store->read(DataFile::PullRequests)['pullRequests'];
        $discarded = 0;
        $pullRequests = [];

        foreach ($stored as $node) {
            $pullRequest = $this->mapper->fromStored($node);

            if ($pullRequest === null || $this->configuration->isExcluded($pullRequest->authorLogin)) {
                ++$discarded;

                continue;
            }

            $pullRequests[] = $pullRequest;
        }

        $this->io->text(sprintf(
            '%d pull requests read, %d discarded: unmerged, excluded author or unusable merge date.',
            count($stored),
            $discarded,
        ));

        $contributors = $this->aggregator->aggregate(
            $this->store->read(DataFile::Contributors),
            $pullRequests,
            $this->configuration,
        );
        $contributors['updatedAt'] = (new DateTimeImmutable())->format(\DATE_ATOM);

        $this->store->write(DataFile::ContributorsPullRequests, $contributors);

        return $this->done(sprintf('%d contributors generated', count($contributors) - 1));
    }
}
