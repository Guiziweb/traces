<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Api\Connection;
use PrestaShop\Traces\Storage\DataFile;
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

        $time = time();
        $this->output->writeLn([count($this->orgRepositories) . ' repositories to scan.']);
        $this->fetchOrgPullRequests();
        $this->output->writeLn(['', 'Output generated in ' . (time() - $time) . 's.']);

        return 0;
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

        foreach ($this->orgRepositories as $repository) {
            $this->output->writeLn(['', 'Repository : ' . $this->configuration->organization . '/' . $repository]);

            $pullRequestsCount = 0;
            $variables = ['org' => $this->configuration->organization, 'repo' => $repository];

            foreach ($this->paginator->paginate($graphQL, $variables, Connection::PullRequests) as $page) {
                $pullRequestsCount += count($page['nodes']);

                foreach ($page['nodes'] as $node) {
                    $pullRequests[] = $this->reviewedPullRequestMapper->fromNode($node);
                }

                $this->output->writeLn([
                    'Repository : ' . $this->configuration->organization . '/' . $repository
                    . ' > Status: ' . $pullRequestsCount . ' / ' . $page['totalCount']
                    . ' - Total: ' . count($pullRequests)]);
            }

            $this->store->write(DataFile::PullRequestsAll, $pullRequests);
        }
    }
}
