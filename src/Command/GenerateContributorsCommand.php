<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use DateTimeImmutable;
use PrestaShop\Traces\Storage\DataFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:contributors',
    description: 'Generate contributors statistics from merged PRs',
)]
class GenerateContributorsCommand extends AbstractCommand
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $stored = $this->store->read(DataFile::PullRequests)['pullRequests'];
        $this->output->writeLn([sprintf('=== Data : %d PRs processed', count($stored))]);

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

        $this->output->writeLn([
            sprintf(
                '=== Data : %d PRs removed (PR Not in Status = Merged || PR has a Bot Author || PR has no valid merge date)',
                $discarded,
            ),
            '',
        ]);

        $contributors = $this->aggregator->aggregate(
            $this->store->read(DataFile::Contributors),
            $pullRequests,
            $this->configuration,
        );
        $contributors['updatedAt'] = (new DateTimeImmutable())->format(\DATE_ATOM);

        $this->store->write(DataFile::ContributorsPullRequests, $contributors);

        return 0;
    }
}
