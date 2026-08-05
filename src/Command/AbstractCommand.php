<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Aggregator\ContributorAggregator;
use PrestaShop\Traces\Config\Configuration;
use PrestaShop\Traces\Config\ConfigurationLoader;
use PrestaShop\Traces\Model\MergedPullRequestMapper;
use PrestaShop\Traces\Service\Github;
use PrestaShop\Traces\Service\GraphQLPaginator;
use PrestaShop\Traces\Storage\JsonStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractCommand extends Command
{
    protected OutputInterface $output;

    protected Configuration $configuration;

    public function __construct(
        protected readonly Github $github,
        protected readonly GraphQLPaginator $paginator,
        protected readonly JsonStore $store,
        protected readonly MergedPullRequestMapper $mapper,
        protected readonly ContributorAggregator $aggregator,
        private readonly ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('config', 'c', InputOption::VALUE_OPTIONAL, '', 'config.dist.yml');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->output = $output;
        $this->configuration = $this->configurationLoader->load($input->getOption('config'));

        return 0;
    }
}
