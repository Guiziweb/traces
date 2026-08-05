<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Aggregator\ActivityAggregator;
use PrestaShop\Traces\Aggregator\ContributorAggregator;
use PrestaShop\Traces\Aggregator\IdentityResolver;
use PrestaShop\Traces\Aggregator\RankingBuilder;
use PrestaShop\Traces\Aggregator\SecurityRankingBuilder;
use PrestaShop\Traces\Api\GraphQLPaginator;
use PrestaShop\Traces\Api\RestClient;
use PrestaShop\Traces\Config\Configuration;
use PrestaShop\Traces\Config\ConfigurationLoader;
use PrestaShop\Traces\Model\AdvisoryMapper;
use PrestaShop\Traces\Model\IssueMapper;
use PrestaShop\Traces\Model\MergedPullRequestMapper;
use PrestaShop\Traces\Model\ReviewedPullRequestMapper;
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
        protected readonly RestClient $rest,
        protected readonly GraphQLPaginator $paginator,
        protected readonly JsonStore $store,
        protected readonly MergedPullRequestMapper $mapper,
        protected readonly AdvisoryMapper $advisoryMapper,
        protected readonly IssueMapper $issueMapper,
        protected readonly ReviewedPullRequestMapper $reviewedPullRequestMapper,
        protected readonly ContributorAggregator $aggregator,
        protected readonly ActivityAggregator $activityAggregator,
        protected readonly IdentityResolver $identityResolver,
        protected readonly RankingBuilder $rankingBuilder,
        protected readonly SecurityRankingBuilder $securityRankingBuilder,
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
