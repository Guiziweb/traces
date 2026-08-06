<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Console\RepositoryProgress;
use Guiziweb\Traces\Model\ReviewedPullRequestMapper;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:pullrequests:all',
    description: 'Fetch all pull requests (any state) and their reviewers from Github',
)]
class FetchPullRequestsAllCommand extends AbstractCommand
{
    /** @var array<string> */
    protected array $orgRepositories = [];

    public function __construct(
        private readonly GraphQLPaginator $paginator,
        private readonly ReviewedPullRequestMapper $reviewedPullRequestMapper,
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
        $this->fetchOrgPullRequests();

        return $this->done('Pull requests fetched');
    }

    protected function fetchOrgPullRequests(): void
    {
        $pullRequests = [];
        $this->store->remove(DataFile::PullRequestsAll);

        $graphQL = <<<'GRAPHQL'
            query ($org: String!, $repo: String!, $after: String) {
              repository(name: $repo, owner: $org) {
                pullRequests(first: 25, after: $after, states: [OPEN, MERGED, CLOSED], orderBy: {field: CREATED_AT, direction: DESC}) {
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
                    reviews(first: 100) {
                      nodes {
                        submittedAt
                        author {
                          login
                          avatarUrl
                          url
                          ... on User {
                            name
                          }
                        }
                      }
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

                foreach ($page['nodes'] as $node) {
                    $pullRequests[] = $this->reviewedPullRequestMapper->fromNode($node, $repository);
                }

                $progress->page($repository, $pullRequestsCount, $page['totalCount']);
            }

            $progress->advance();

            $this->store->write(DataFile::PullRequestsAll, $pullRequests);
        }

        $progress->finish();
    }
}
