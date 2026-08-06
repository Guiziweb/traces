<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Api;

use Generator;
use RuntimeException;

class GraphQLPaginator
{
    public function __construct(private readonly GraphQLClient $client)
    {
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return Generator<int, array{nodes: array<int, array<string, mixed>>, totalCount: int}>
     */
    public function paginate(string $query, array $variables, Connection $connection): Generator
    {
        $after = null;

        do {
            $response = $this->client->execute($query, $variables + ['after' => $after]);
            $page = $this->extractConnection($response, $connection);

            yield [
                'nodes' => $page['nodes'],
                'totalCount' => $page['totalCount'],
            ];

            $previous = $after;
            $after = $page['pageInfo']['endCursor'];

            if ($page['pageInfo']['hasNextPage'] === true && $after === $previous) {
                throw new RuntimeException(sprintf('Pagination of "%s" is not progressing.', $connection->value));
            }
        } while ($page['pageInfo']['hasNextPage'] === true);
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array{nodes: array<int, array<string, mixed>>, totalCount: int, pageInfo: array{endCursor: string|null, hasNextPage: bool}}
     */
    private function extractConnection(array $response, Connection $connection): array
    {
        $node = $response['data'] ?? null;

        foreach ($connection->segments() as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                throw new RuntimeException(sprintf('Connection "%s" not found in the GraphQL response.', $connection->value));
            }
            $node = $node[$segment];
        }

        foreach (['nodes', 'totalCount', 'pageInfo'] as $key) {
            if (!is_array($node) || !array_key_exists($key, $node)) {
                throw new RuntimeException(sprintf('Connection "%s" has no "%s"; the query must select it.', $connection->value, $key));
            }
        }

        $pageInfo = is_array($node['pageInfo']) ? $node['pageInfo'] : [];
        $nodes = is_array($node['nodes']) ? $node['nodes'] : [];

        return [
            'nodes' => array_values(array_map(self::fields(...), array_filter($nodes, is_array(...)))),
            'totalCount' => is_int($node['totalCount']) ? $node['totalCount'] : 0,
            'pageInfo' => [
                'endCursor' => is_string($pageInfo['endCursor'] ?? null) ? $pageInfo['endCursor'] : null,
                'hasNextPage' => ($pageInfo['hasNextPage'] ?? false) === true,
            ],
        ];
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function fields(array $node): array
    {
        $fields = [];
        foreach ($node as $name => $value) {
            $fields[(string) $name] = $value;
        }

        return $fields;
    }
}
