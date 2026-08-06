<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:repositories',
    description: 'Fetch repositories from Github',
)]
final class FetchRepositoriesCommand extends AbstractCommand
{
    public function __construct(
        private readonly GraphQLPaginator $paginator,
        JsonStore $store,
        ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct($store, $configurationLoader);
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repositories = $this->fetchOrgRepositories();
        $this->store->write(DataFile::Repositories, $repositories);

        $uncategorised = array_diff(
            $repositories,
            $this->configuration->mirroredRepositories,
            ...array_values($this->configuration->repositoryCategories),
        );

        if ($uncategorised !== []) {
            $this->io->warning(sprintf(
                'Not categorised, and left in `%s`: %s',
                Configuration::FALLBACK_CATEGORY,
                implode(', ', $uncategorised),
            ));
        }

        return $this->done(sprintf('%d repositories fetched', count($repositories)));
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
