<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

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
        $this->fetchOrgIssues();
        $this->output->writeLn(['', 'Output generated in ' . (time() - $time) . 's.']);

        return 0;
    }

    protected function fetchOrgIssues(): void
    {
        $issues = [];
        if (file_exists(self::FILE_ISSUES)) {
            unlink(self::FILE_ISSUES);
        }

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

        foreach ($this->orgRepositories as $repository) {
            $this->output->writeLn(['', 'Repository : ' . $this->configuration->organization . '/' . $repository]);

            $issuesCount = 0;
            $variables = ['org' => $this->configuration->organization, 'repo' => $repository];

            foreach ($this->paginator->paginate($graphQL, $variables, 'repository.issues') as $page) {
                $issuesCount += count($page['nodes']);

                foreach ($page['nodes'] as $node) {
                    $author = $node['author'] ?? null;
                    $issues[] = [
                        'number' => $node['number'],
                        'login' => $author['login'] ?? null,
                        'name' => $author['name'] ?? null,
                        'avatar_url' => $author['avatarUrl'] ?? null,
                        'html_url' => $author['url'] ?? null,
                        'repository' => $node['repository']['name'],
                        'createdAt' => $node['createdAt'] ?? null,
                    ];
                }

                $this->output->writeLn([
                    'Repository : ' . $this->configuration->organization . '/' . $repository
                    . ' > Status: ' . $issuesCount . ' / ' . $page['totalCount']
                    . ' - Total: ' . count($issues)]);
            }

            file_put_contents(self::FILE_ISSUES, json_encode($issues, \JSON_PRETTY_PRINT));
        }
    }
}
