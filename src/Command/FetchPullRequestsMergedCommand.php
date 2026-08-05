<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Api\Connection;
use PrestaShop\Traces\Storage\DataFile;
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

    protected function configure(): void
    {
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $this->orgRepositories = $this->store->read(DataFile::Repositories);

        $time = time();

        $this->output->writeLn([count($this->orgRepositories) . ' repositories fetched.']);

        $this->fetchOrgPullRequests();

        $this->output->writeLn(['', 'Output generated in ' . (time() - $time) . 's.']);

        return 0;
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

        foreach ($this->orgRepositories as $repository) {
            $this->output->writeLn(['', 'Repository : ' . $this->configuration->organization . '/' . $repository]);

            $pullRequestsCount = 0;
            $variables = ['org' => $this->configuration->organization, 'repo' => $repository];

            foreach ($this->paginator->paginate($graphQL, $variables, Connection::PullRequests) as $page) {
                $pullRequestsCount += count($page['nodes']);
                $pullRequests = array_merge($pullRequests, $page['nodes']);

                $this->store->write(DataFile::PullRequests, [
                    'pullRequests' => $pullRequests,
                ]);

                $this->output->writeLn([
                    'Repository : ' . $this->configuration->organization . '/' . $repository
                    . ' > Status: ' . $pullRequestsCount . ' / ' . $page['totalCount']
                    . ' - Total: ' . count($pullRequests)]);
            }
        }
    }
}
