<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Config\Configuration;
use PrestaShop\Traces\Config\ConfigurationLoader;
use PrestaShop\Traces\Service\Github;
use PrestaShop\Traces\Service\GraphQLPaginator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class AbstractCommand extends Command
{
    protected const FILE_CONTRIBUTORS_COMMITS = 'contributors.json';

    protected const FILE_CONTRIBUTORS_PRS = 'contributors_prs.json';

    protected const FILE_PULLREQUESTS = 'gh_pullrequests.json';

    protected const FILE_REPOSITORIES = 'gh_repositories.json';

    protected const FILE_NEW_CONTRIBUTORS = 'newcontributors.json';

    protected const FILE_ISSUES = 'gh_issues.json';

    protected const FILE_PULLREQUESTS_ALL = 'gh_pullrequests_all.json';

    protected const FILE_TOP_REVIEWERS = 'top_reviewers.json';

    protected const FILE_TOP_ISSUES = 'top_issues.json';

    protected const FILE_TOP_PULLREQUESTS = 'top_pullrequests.json';

    protected const FILE_SECURITY_ADVISORIES = 'gh_security_advisories.json';

    protected const FILE_TOP_SECURITY = 'top_security.json';

    protected Github $github;

    protected GraphQLPaginator $paginator;

    protected OutputInterface $output;

    protected Configuration $configuration;

    protected function configure(): void
    {
        $this
            ->addOption(
                'ghtoken',
                null,
                InputOption::VALUE_OPTIONAL,
                '',
                isset($_ENV['GH_TOKEN']) ? (string) $_ENV['GH_TOKEN'] : null,
            )
            ->addOption('config', 'c', InputOption::VALUE_OPTIONAL, '', 'config.dist.yml');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->github = new Github(APPVAR_DIR, $input->getOption('ghtoken'));
        $this->paginator = new GraphQLPaginator($this->github);
        $this->output = $output;
        $this->configuration = (new ConfigurationLoader())->load($input->getOption('config'));

        return 0;
    }
}
