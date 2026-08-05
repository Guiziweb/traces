<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class FetchRepositoriesCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('traces:fetch:repositories')
            ->setDescription('Fetch repositories from Github')
            ->addOption(
                'ghtoken',
                null,
                InputOption::VALUE_OPTIONAL,
                '',
                isset($_ENV['GH_TOKEN']) ? (string) $_ENV['GH_TOKEN'] : null,
            )
            ->addOption('config', 'c', InputOption::VALUE_OPTIONAL, '', 'config.dist.yml')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $time = time();

        $this->fetchConfiguration($input->getOption('config'));

        $repositories = $this->fetchOrgRepositories();
        file_put_contents(self::FILE_REPOSITORIES, json_encode($repositories, \JSON_PRETTY_PRINT));
        $this->output->writeLn([
            count($repositories) . ' repositories fetched.',
            '',
            'Output generated in ' . (time() - $time) . 's.',
        ]);

        return 0;
    }

    /**
     * @return array<string>
     */
    protected function fetchOrgRepositories(): array
    {
        $graphQL = <<<'GRAPHQL'
            query ($org: String!, $after: String) {
              organization(login: $org) {
                repositories(first: 100, after: $after, isFork: false, privacy: PUBLIC) {
                  totalCount
                  pageInfo {
                    endCursor
                    hasNextPage
                  }
                  nodes {
                    isArchived
                    name
                  }
                }
              }
            }
            GRAPHQL;

        $repositories = [];
        $pages = $this->paginator->paginate($graphQL, ['org' => self::ORGANIZATION], 'organization.repositories');

        foreach ($pages as $page) {
            foreach ($page['nodes'] as $node) {
                if (!$node['isArchived'] || in_array($node['name'], $this->configKeepedRepositories, true)) {
                    $repositories[] = $node['name'];
                }
            }
        }

        return $repositories;
    }
}
