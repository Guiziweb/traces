<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Storage\DataFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:topsecurity',
    description: 'Generate the security contributors leaderboard from fetched advisory credits',
)]
class GenerateTopSecurityCommand extends AbstractCommand
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $advisories = $this->store->read(DataFile::SecurityAdvisories);
        $contributors = $this->store->exists(DataFile::ContributorsPullRequests)
            ? $this->store->read(DataFile::ContributorsPullRequests)
            : [];

        $this->store->write(
            DataFile::TopSecurity,
            $this->securityRankingBuilder->build($advisories, $contributors, $this->configuration),
        );

        $this->output->writeLn(['', 'Top security generated.']);

        return 0;
    }
}
