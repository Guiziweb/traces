<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Aggregator\SecurityRankingBuilder;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\Advisory;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:generate:topsecurity',
    description: 'Generate the security contributors leaderboard from fetched advisory credits',
)]
final class GenerateTopSecurityCommand extends AbstractCommand
{
    public function __construct(
        private readonly SecurityRankingBuilder $securityRankingBuilder,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $advisories = array_map(
            Advisory::fromStored(...),
            $this->store->readEntries(DataFile::SecurityAdvisories),
        );
        $contributors = $this->store->exists(DataFile::ContributorsPullRequests)
            ? $this->store->read(DataFile::ContributorsPullRequests)
            : [];

        $this->store->write(
            DataFile::TopSecurity,
            $this->securityRankingBuilder->build($advisories, $contributors, $this->configuration),
        );

        return $this->done('Top security generated');
    }
}
