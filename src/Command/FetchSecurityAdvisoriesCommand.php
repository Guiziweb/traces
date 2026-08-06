<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Api\RestClient;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Console\RepositoryProgress;
use Guiziweb\Traces\Model\AdvisoryMapper;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:security-advisories',
    description: 'Fetch published security advisories and their credits from Github',
)]
class FetchSecurityAdvisoriesCommand extends AbstractCommand
{
    /** @var array<string> */
    protected array $orgRepositories = [];

    public function __construct(
        private readonly RestClient $rest,
        private readonly AdvisoryMapper $advisoryMapper,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    protected function configure(): void
    {
        parent::configure();
        $this
            ->addOption('repository', 'r', InputOption::VALUE_OPTIONAL, 'GitHub repository');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $repository = $input->getOption('repository');
        if (!empty($repository)) {
            $this->orgRepositories = [$repository];
        } else {
            $this->orgRepositories = $this->store->read(DataFile::Repositories);
        }

        $this->io->text(sprintf('%d repositories to scan.', count($this->orgRepositories)));
        $this->fetchOrgSecurityAdvisories();

        return $this->done('Security advisories fetched');
    }

    protected function fetchOrgSecurityAdvisories(): void
    {
        $advisories = [];
        $this->store->remove(DataFile::SecurityAdvisories);

        $progress = new RepositoryProgress($this->output, count($this->orgRepositories));
        $progress->start();

        foreach ($this->orgRepositories as $repository) {
            $progress->startRepository($repository);

            $nodes = $this->rest->getRepoSecurityAdvisories($this->configuration->organization, $repository);

            foreach ($nodes as $node) {
                $advisory = $this->advisoryMapper->fromNode($node, $repository);

                if ($advisory !== null) {
                    $advisories[] = $advisory;
                }
            }

            $progress->page($repository, count($nodes), count($advisories));
            $progress->advance();
        }

        $progress->finish();

        $this->store->write(DataFile::SecurityAdvisories, $advisories);
    }
}
