<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Service;

use Generator;
use RuntimeException;

class GraphQLPaginator
{
    public function __construct(private readonly Github $github)
    {
    }

    /**
     * @param array<string, mixed> $variables
     * @param string               $connection dotted path, e.g. `repository.pullRequests`
     *
     * @return Generator<int, array{nodes: array<int, array<string, mixed>>, totalCount: int}>
     */
    public function paginate(string $query, array $variables, string $connection): Generator
    {
        $after = null;

        do {
            $response = $this->github->apiSearchGraphQL($query, $variables + ['after' => $after]);
            $page = $this->extractConnection($response, $connection);

            yield [
                'nodes' => $page['nodes'],
                'totalCount' => $page['totalCount'],
            ];

            $previous = $after;
            $after = $page['pageInfo']['endCursor'];

            if ($page['pageInfo']['hasNextPage'] === true && $after === $previous) {
                throw new RuntimeException(sprintf('Pagination of "%s" is not progressing.', $connection));
            }
        } while ($page['pageInfo']['hasNextPage'] === true);
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array{nodes: array<int, array<string, mixed>>, totalCount: int, pageInfo: array{endCursor: string|null, hasNextPage: bool}}
     */
    private function extractConnection(array $response, string $connection): array
    {
        $node = $response['data'] ?? null;

        foreach (explode('.', $connection) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                throw new RuntimeException(sprintf('Connection "%s" not found in the GraphQL response.', $connection));
            }
            $node = $node[$segment];
        }

        foreach (['nodes', 'totalCount', 'pageInfo'] as $key) {
            if (!is_array($node) || !array_key_exists($key, $node)) {
                throw new RuntimeException(sprintf('Connection "%s" has no "%s"; the query must select it.', $connection, $key));
            }
        }

        return $node;
    }
}
