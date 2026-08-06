<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Aggregator\CommitsAggregator;
use Guiziweb\Traces\Api\RestClient;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\ContributorProfileMapper;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:contributors',
    description: 'Fetch contributors from Github',
)]
class FetchContributorsCommand extends AbstractCommand
{
    public function __construct(
        private readonly RestClient $rest,
        private readonly CommitsAggregator $commitsAggregator,
        private readonly ContributorProfileMapper $profileMapper,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    protected function configure(): void
    {
        parent::configure();
        $this
            ->addOption('repository', 'r', InputOption::VALUE_OPTIONAL, 'GitHub repository')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $repository = $input->getOption('repository');
        $repositories = empty($repository) ? $this->store->read(DataFile::Repositories) : [$repository];

        $contributors = $this->fetchContributors($repositories);
        $this->store->write(DataFile::Contributors, $contributors);

        return $this->done(sprintf('%d contributors fetched', count($contributors)));
    }

    /**
     * @param array<string> $repositories
     *
     * @return array<string, array<string, mixed>|string>
     */
    private function fetchContributors(array $repositories): array
    {
        $this->io->text(sprintf('%d repositories to scan.', count($repositories)));

        $users = [];
        $progressBar = new ProgressBar($this->output, count($repositories));
        $progressBar->start();

        foreach ($repositories as $repository) {
            $mirrored = $this->configuration->hasMirroredCommits($repository);
            $section = $this->configuration->categoryOf($repository);

            foreach ($this->rest->getContributors($this->configuration->organization, $repository) as $contributor) {
                $login = (string) $contributor['login'];

                if ($this->configuration->isExcluded($login)) {
                    continue;
                }

                $profile = $this->rest->getUser($login) ?: $contributor;

                $users[$login] ??= $this->commitsAggregator->initialise(
                    $this->profileMapper->fromUser($profile, $this->configuration),
                    $this->configuration,
                );

                if ($mirrored) {
                    continue;
                }

                $users[$login] = $this->commitsAggregator->add(
                    $users[$login],
                    $repository,
                    $section,
                    (int) $contributor['contributions'],
                );
            }

            $progressBar->advance();
        }

        $progressBar->finish();

        return $this->commitsAggregator->finalise($users);
    }
}
