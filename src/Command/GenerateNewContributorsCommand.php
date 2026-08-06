<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Aggregator\NewContributorsAggregator;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\MergedPullRequestMapper;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:newcontributors',
    description: 'Generate New Contributors from Merged PRs and list of contributors',
)]
final class GenerateNewContributorsCommand extends AbstractCommand
{
    public function __construct(
        private readonly MergedPullRequestMapper $mapper,
        private readonly NewContributorsAggregator $newContributorsAggregator,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    #[\Override]
    protected function configure(): void
    {
        parent::configure();
        $this
            ->addOption('limitNew', null, InputOption::VALUE_OPTIONAL, '', 10)
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $contributors = ContributorCollection::fromArray($this->store->read(DataFile::Contributors));

        $pullRequests = [];
        foreach ($this->store->readEntries(DataFile::PullRequests, 'pullRequests') as $node) {
            $pullRequest = $this->mapper->fromStored($node);

            if ($pullRequest !== null) {
                $pullRequests[] = $pullRequest;
            }
        }

        $newcomers = $this->newContributorsAggregator->aggregate(
            $pullRequests,
            $contributors,
            $this->configuration,
            (int) $input->getOption('limitNew'),
        );

        $this->store->write(DataFile::NewContributors, $newcomers);

        return $this->done(sprintf('%d newcomers picked among %d contributors', count($newcomers), count($contributors)));
    }
}
