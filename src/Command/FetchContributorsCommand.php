<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Storage\DataFile;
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

        $this->output->writeLn('Fetching contributors data for these repositories: ' . implode(', ', $repositories));

        $time = time();
        $contributors = $this->fetchContributors($repositories);
        $this->store->write(DataFile::Contributors, $contributors);

        $this->output->writeLn([
            '',
            count($contributors) . ' contributors fetched.',
            '',
            'Output generated in ' . (time() - $time) . 's.',
        ]);

        return 0;
    }

    /**
     * @param array<string> $repositories
     *
     * @return array<string, array<string, mixed>|string>
     */
    private function fetchContributors(array $repositories): array
    {
        $this->output->writeLn(sprintf('Loading contributors from %d repositories...', count($repositories)));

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
