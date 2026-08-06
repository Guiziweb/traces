<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Aggregator\ActivityAggregator;
use Guiziweb\Traces\Aggregator\CommitsAggregator;
use Guiziweb\Traces\Aggregator\ContributorAggregator;
use Guiziweb\Traces\Aggregator\IdentityResolver;
use Guiziweb\Traces\Aggregator\NewContributorsAggregator;
use Guiziweb\Traces\Aggregator\RankingBuilder;
use Guiziweb\Traces\Aggregator\SecurityRankingBuilder;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Api\RestClient;
use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Model\AdvisoryMapper;
use Guiziweb\Traces\Model\ContributorProfileMapper;
use Guiziweb\Traces\Model\IssueMapper;
use Guiziweb\Traces\Model\MergedPullRequestMapper;
use Guiziweb\Traces\Model\ReviewedPullRequestMapper;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class AbstractCommand extends Command
{
    protected OutputInterface $output;

    protected SymfonyStyle $io;

    protected Configuration $configuration;

    private int $startedAt;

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
        protected readonly CommitsAggregator $commitsAggregator,
        protected readonly ContributorProfileMapper $profileMapper,
        protected readonly IdentityResolver $identityResolver,
        protected readonly NewContributorsAggregator $newContributorsAggregator,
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
        $this->io = new SymfonyStyle($input, $output);
        $this->configuration = $this->configurationLoader->load($input->getOption('config'));
        $this->startedAt = time();

        return 0;
    }

    protected function done(string $message): int
    {
        $this->io->success(sprintf('%s in %ds.', $message, time() - $this->startedAt));

        return 0;
    }
}
