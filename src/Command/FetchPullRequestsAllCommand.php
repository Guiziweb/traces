<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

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

        if (!file_exists(self::FILE_REPOSITORIES)) {
            $this->output->writeLn(self::FILE_REPOSITORIES . ' is missing. Please execute `php bin/console traces:fetch:repositories`');

            return 1;
        }

        $repository = $input->getOption('repository');
        if (!empty($repository)) {
            $this->orgRepositories = [$repository];
        } else {
            $this->orgRepositories = json_decode(file_get_contents(self::FILE_REPOSITORIES) ?: '', true);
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
        if (file_exists(self::FILE_PULLREQUESTS_ALL)) {
            unlink(self::FILE_PULLREQUESTS_ALL);
        }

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

            foreach ($this->paginator->paginate($graphQL, $variables, 'repository.pullRequests') as $page) {
                $pullRequestsCount += count($page['nodes']);

                foreach ($page['nodes'] as $node) {
                    $reviewers = [];
                    foreach ($node['reviews']['nodes'] as $review) {
                        $reviewer = $review['author'] ?? null;
                        $reviewerLogin = $reviewer['login'] ?? null;
                        if ($reviewerLogin !== null && !isset($reviewers[$reviewerLogin])) {
                            $reviewers[$reviewerLogin] = [
                                'login' => $reviewerLogin,
                                'name' => $reviewer['name'] ?? null,
                                'avatar_url' => $reviewer['avatarUrl'] ?? null,
                                'html_url' => $reviewer['url'] ?? null,
                                'submittedAt' => $review['submittedAt'] ?? null,
                            ];
                        }
                    }
                    $author = $node['author'] ?? null;
                    $pullRequests[] = [
                        'number' => $node['number'],
                        'login' => $author['login'] ?? null,
                        'name' => $author['name'] ?? null,
                        'avatar_url' => $author['avatarUrl'] ?? null,
                        'html_url' => $author['url'] ?? null,
                        'createdAt' => $node['createdAt'] ?? null,
                        'reviewers' => array_values($reviewers),
                    ];
                }

                $this->output->writeLn([
                    'Repository : ' . $this->configuration->organization . '/' . $repository
                    . ' > Status: ' . $pullRequestsCount . ' / ' . $page['totalCount']
                    . ' - Total: ' . count($pullRequests)]);
            }

            file_put_contents(self::FILE_PULLREQUESTS_ALL, json_encode($pullRequests, \JSON_PRETTY_PRINT));
        }
    }
}
