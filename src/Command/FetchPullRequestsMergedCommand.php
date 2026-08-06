<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Console\RepositoryProgress;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:pullrequests:merged',
    description: 'Fetch merged pullrequests from Github',
)]
class FetchPullRequestsMergedCommand extends AbstractCommand
{
    /** @var array<string> */
    protected array $orgRepositories = [];

    public function __construct(
        private readonly GraphQLPaginator $paginator,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    protected function configure(): void
    {
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $this->orgRepositories = $this->store->read(DataFile::Repositories);

        $this->io->text(sprintf('%d repositories to scan.', count($this->orgRepositories)));
        $this->fetchOrgPullRequests();

        return $this->done('Merged pull requests fetched');
    }

    protected function fetchOrgPullRequests(): void
    {
        $pullRequests = [];
        $this->store->remove(DataFile::PullRequests);

        $graphQL = <<<'GRAPHQL'
            query ($org: String!, $repo: String!, $after: String) {
              repository(name: $repo, owner: $org) {
                pullRequests(first: 100, after: $after, states: [MERGED], orderBy: {field: CREATED_AT, direction: DESC}) {
                  totalCount
                  pageInfo {
                    endCursor
                    hasNextPage
                  }
                  nodes {
                    number
                    title
                    body
                    state
                    author {
                      login
                    }
                    milestone {
                      title
                    }
                    repository {
                      name
                      owner {
                        login
                      }
                    }
                    createdAt
                    updatedAt
                    mergedAt
                    commits {
                      totalCount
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

            $pullRequestsCount = 0;
            $variables = ['org' => $this->configuration->organization, 'repo' => $repository];

            foreach ($this->paginator->paginate($graphQL, $variables, Connection::PullRequests) as $page) {
                $pullRequestsCount += count($page['nodes']);
                $pullRequests = array_merge($pullRequests, $page['nodes']);

                $progress->page($repository, $pullRequestsCount, $page['totalCount']);
            }

            $progress->advance();
        }

        $progress->finish();

        $this->store->write(DataFile::PullRequests, ['pullRequests' => $pullRequests]);
    }
}
