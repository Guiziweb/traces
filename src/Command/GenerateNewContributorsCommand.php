<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Storage\DataFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:newcontributors',
    description: 'Generate New Contributors from Merged PRs and list of contributors',
)]
class GenerateNewContributorsCommand extends AbstractCommand
{
    protected function configure(): void
    {
        parent::configure();
        $this
            ->addOption('limitNew', null, InputOption::VALUE_OPTIONAL, '', 10)
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $contributors = $this->store->read(DataFile::Contributors);

        $pullRequests = [];
        foreach ($this->store->read(DataFile::PullRequests)['pullRequests'] as $node) {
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

        $this->output->writeLn(sprintf(
            'Generated %d new contributors (picked among %d).',
            count($newcomers),
            count($contributors),
        ));

        return 0;
    }
}
