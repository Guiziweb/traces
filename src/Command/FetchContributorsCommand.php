<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Aggregator\CommitsAggregator;
use Guiziweb\Traces\Api\RestClient;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\ContributorCollection;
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
final class FetchContributorsCommand extends AbstractCommand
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

    #[\Override]
    protected function configure(): void
    {
        parent::configure();
        $this
            ->addOption('repository', 'r', InputOption::VALUE_OPTIONAL, 'GitHub repository')
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = $input->getOption('repository');
        $repositories = empty($repository) ? $this->store->readNames(DataFile::Repositories) : [$repository];

        $contributors = $this->fetchContributors($repositories);
        $this->store->write(DataFile::Contributors, $contributors->toArray());

        return $this->done(sprintf('%d contributors fetched', count($contributors)));
    }

    /**
     * @param array<string> $repositories
     */
    private function fetchContributors(array $repositories): ContributorCollection
    {
        $this->io->text(sprintf('%d repositories to scan.', count($repositories)));

        $users = new ContributorCollection();
        $progressBar = new ProgressBar($this->io, count($repositories));
        $progressBar->start();

        foreach ($repositories as $repository) {
            $mirrored = $this->configuration->hasMirroredCommits($repository);
            $section = $this->configuration->categoryOf($repository);

            foreach ($this->rest->getContributors($this->configuration->organization, $repository) as $contributor) {
                $login = (string) $contributor['login'];

                if ($this->configuration->isExcluded($login)) {
                    continue;
                }

                if (!$users->has($login)) {
                    $profile = $this->rest->getUser($login) ?: $contributor;

                    $users->set($login, $this->commitsAggregator->initialise(
                        $this->profileMapper->fromUser($profile, $this->configuration),
                        $this->configuration,
                    ));
                }

                if ($mirrored) {
                    continue;
                }

                $users->get($login)?->addCommits($repository, $section, (int) $contributor['contributions']);
            }

            $progressBar->advance();
        }

        $progressBar->finish();

        return $this->commitsAggregator->finalise($users);
    }
}
