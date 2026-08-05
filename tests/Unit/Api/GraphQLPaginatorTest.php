<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Api;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Api\Connection;
use PrestaShop\Traces\Api\GraphQLClient;
use PrestaShop\Traces\Api\GraphQLPaginator;
use RuntimeException;

#[CoversClass(GraphQLPaginator::class)]
final class GraphQLPaginatorTest extends TestCase
{
    public function testItWalksEveryPageUntilTheLastOne(): void
    {
        $paginator = new GraphQLPaginator($this->clientReturning([
            $this->page(['Sylius'], hasNextPage: true, endCursor: 'p1'),
            $this->page(['SyliusResourceBundle'], hasNextPage: false, endCursor: 'p2'),
        ]));

        $pages = iterator_to_array($paginator->paginate('query', [], Connection::Repositories));

        self::assertCount(2, $pages);
        self::assertSame([['name' => 'Sylius']], $pages[0]['nodes']);
        self::assertSame(2, $pages[0]['totalCount']);
    }

    public function testItPassesTheCursorOfThePreviousPage(): void
    {
        $seen = [];
        $client = $this->clientReturning([
            $this->page(['a'], hasNextPage: true, endCursor: 'cursor-1'),
            $this->page(['b'], hasNextPage: false, endCursor: 'cursor-2'),
        ], $seen);

        iterator_to_array((new GraphQLPaginator($client))->paginate('query', ['org' => 'Sylius'], Connection::Repositories));

        self::assertSame(['org' => 'Sylius', 'after' => null], $seen[0]);
        self::assertSame(['org' => 'Sylius', 'after' => 'cursor-1'], $seen[1]);
    }

    public function testItStopsWhenTheCursorDoesNotProgress(): void
    {
        $paginator = new GraphQLPaginator($this->clientReturning([
            $this->page(['a'], hasNextPage: true, endCursor: null),
            $this->page(['a'], hasNextPage: true, endCursor: null),
        ]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Pagination of "organization.repositories" is not progressing.');

        iterator_to_array($paginator->paginate('query', [], Connection::Repositories));
    }

    public function testItReportsAnUnknownConnectionPath(): void
    {
        $paginator = new GraphQLPaginator($this->clientReturning([$this->page(['a'], false, 'p1')]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Connection "repository.pullRequests" not found in the GraphQL response.');

        iterator_to_array($paginator->paginate('query', [], Connection::PullRequests));
    }

    public function testItReportsAConnectionMissingASelection(): void
    {
        $paginator = new GraphQLPaginator($this->clientReturning([
            ['data' => ['organization' => ['repositories' => ['nodes' => [], 'totalCount' => 0]]]],
        ]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Connection "organization.repositories" has no "pageInfo"; the query must select it.');

        iterator_to_array($paginator->paginate('query', [], Connection::Repositories));
    }

    /**
     * @param array<int, array<string, mixed>> $responses
     * @param array<int, array<string, mixed>> $seenVariables
     */
    private function clientReturning(array $responses, array &$seenVariables = []): GraphQLClient
    {
        $client = $this->createMock(GraphQLClient::class);
        $client->method('execute')->willReturnCallback(
            function (string $query, array $variables) use (&$responses, &$seenVariables): array {
                $seenVariables[] = $variables;

                return array_shift($responses) ?? throw new RuntimeException('no response left');
            },
        );

        return $client;
    }

    /**
     * @param array<int, string> $names
     *
     * @return array<string, mixed>
     */
    private function page(array $names, bool $hasNextPage, ?string $endCursor): array
    {
        return ['data' => ['organization' => ['repositories' => [
            'nodes' => array_map(fn (string $name): array => ['name' => $name], $names),
            'totalCount' => 2,
            'pageInfo' => ['hasNextPage' => $hasNextPage, 'endCursor' => $endCursor],
        ]]]];
    }
}
