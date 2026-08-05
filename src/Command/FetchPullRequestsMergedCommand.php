<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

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

        if (!file_exists(self::FILE_REPOSITORIES)) {
            $this->output->writeLn(self::FILE_REPOSITORIES . ' is missing. Please execute `php bin/console traces:fetch:repositories`');

            return 1;
        }

        $this->orgRepositories = json_decode(file_get_contents(self::FILE_REPOSITORIES) ?: '', true);

        $time = time();

        $this->output->writeLn([count($this->orgRepositories) . ' repositories fetched.']);

        $this->fetchOrgPullRequests();

        $this->output->writeLn(['', 'Output generated in ' . (time() - $time) . 's.']);

        return 0;
    }

    protected function fetchOrgPullRequests(): void
    {
        $pullRequests = [];
        if (file_exists(self::FILE_PULLREQUESTS)) {
            unlink(self::FILE_PULLREQUESTS);
        }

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

            foreach ($this->paginator->paginate($graphQL, $variables, 'repository.pullRequests') as $page) {
                $pullRequestsCount += count($page['nodes']);
                $pullRequests = array_merge($pullRequests, $page['nodes']);

                file_put_contents(self::FILE_PULLREQUESTS, json_encode([
                    'pullRequests' => $pullRequests,
                ], \JSON_PRETTY_PRINT));

                $this->output->writeLn([
                    'Repository : ' . $this->configuration->organization . '/' . $repository
                    . ' > Status: ' . $pullRequestsCount . ' / ' . $page['totalCount']
                    . ' - Total: ' . count($pullRequests)]);
            }
        }
    }
}
