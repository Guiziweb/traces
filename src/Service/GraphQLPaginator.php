<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Service;

use Generator;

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

            $after = $page['pageInfo']['endCursor'];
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
                throw new \RuntimeException(sprintf('Connection "%s" not found in the GraphQL response.', $connection));
            }
            $node = $node[$segment];
        }

        return $node;
    }
}
