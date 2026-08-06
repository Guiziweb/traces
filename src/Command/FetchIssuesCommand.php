<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Console\RepositoryProgress;
use Guiziweb\Traces\Model\IssueMapper;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:issues',
    description: 'Fetch issues (excluding pull requests) from Github',
)]
class FetchIssuesCommand extends AbstractCommand
{
    /** @var array<string> */
    protected array $orgRepositories = [];

    public function __construct(
        private readonly GraphQLPaginator $paginator,
        private readonly IssueMapper $issueMapper,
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
        $this->fetchOrgIssues();

        return $this->done('Issues fetched');
    }

    protected function fetchOrgIssues(): void
    {
        $issues = [];
        $this->store->remove(DataFile::Issues);

        $graphQL = <<<'GRAPHQL'
            query ($org: String!, $repo: String!, $after: String) {
              repository(name: $repo, owner: $org) {
                issues(first: 100, after: $after, states: [OPEN, CLOSED], orderBy: {field: CREATED_AT, direction: DESC}) {
                  totalCount
                  pageInfo {
                    endCursor
                    hasNextPage
                  }
                  nodes {
                    number
                    createdAt
                    author {
                      login
                      avatarUrl
                      url
                      ... on User {
                        name
                      }
                    }
                    repository {
                      name
                    }
                  }
                }
              }
            }
            GRAPHQL;

        $progress = new RepositoryProgress($this->output, count($this->orgRepositories));
        $progress->start();

        foreach ($this->orgRepositories as $repository) {
            $progress->startRepository($repository);

            $issuesCount = 0;
            $variables = ['org' => $this->configuration->organization, 'repo' => $repository];

            foreach ($this->paginator->paginate($graphQL, $variables, Connection::Issues) as $page) {
                $issuesCount += count($page['nodes']);

                foreach ($page['nodes'] as $node) {
                    $issues[] = $this->issueMapper->fromNode($node);
                }

                $progress->page($repository, $issuesCount, $page['totalCount']);
            }

            $progress->advance();

            $this->store->write(DataFile::Issues, $issues);
        }

        $progress->finish();
    }
}
