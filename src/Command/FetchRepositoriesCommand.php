<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Api\Connection;
use PrestaShop\Traces\Storage\DataFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:repositories',
    description: 'Fetch repositories from Github',
)]
class FetchRepositoriesCommand extends AbstractCommand
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $time = time();

        $repositories = $this->fetchOrgRepositories();
        $this->store->write(DataFile::Repositories, $repositories);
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
        $pages = $this->paginator->paginate($graphQL, ['org' => $this->configuration->organization], Connection::Repositories);

        foreach ($pages as $page) {
            foreach ($page['nodes'] as $node) {
                if (!$node['isArchived'] || in_array($node['name'], $this->configuration->keptRepositories, true)) {
                    $repositories[] = $node['name'];
                }
            }
        }

        return $repositories;
    }
}
