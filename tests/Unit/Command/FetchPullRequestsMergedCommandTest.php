<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Generator;
use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Command\FetchPullRequestsMergedCommand;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FetchPullRequestsMergedCommand::class)]
final class FetchPullRequestsMergedCommandTest extends CommandTestCase
{
    public function testItStoresThePullRequestsOfEveryRepository(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin']);

        $tester = $this->execute($this->command([$this->pullRequest('gsadee')]));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('2 repositories to scan', $tester->getDisplay());
        self::assertStringContainsString('Merged pull requests fetched', $tester->getDisplay());

        self::assertCount(2, $this->store->read(DataFile::PullRequests)['pullRequests']);
    }

    public function testItKeepsTheNodesAsTheyCome(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([$this->pullRequest('gsadee')]));

        $stored = $this->store->read(DataFile::PullRequests)['pullRequests'][0];
        self::assertSame('MERGED', $stored['state']);
        self::assertSame('gsadee', $stored['author']['login']);
    }

    public function testItStartsFromAnEmptyFile(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);
        $this->given(DataFile::PullRequests, ['pullRequests' => [['number' => 99]]]);

        $this->execute($this->command([$this->pullRequest('gsadee')]));

        $stored = $this->store->read(DataFile::PullRequests)['pullRequests'];
        self::assertCount(1, $stored);
        self::assertSame(42, $stored[0]['number']);
    }

    /**
     * @return array<string, mixed>
     */
    private function pullRequest(string $login): array
    {
        return [
            'number' => 42,
            'state' => 'MERGED',
            'author' => ['login' => $login],
            'repository' => ['name' => 'Sylius'],
            'mergedAt' => '2026-01-15T10:00:00Z',
        ];
    }

    /**
     * @param array<array<string, mixed>> $nodes
     */
    private function command(array $nodes): FetchPullRequestsMergedCommand
    {
        $paginator = $this->createMock(GraphQLPaginator::class);
        $paginator->method('paginate')->willReturnCallback(
            static fn (string $query, array $variables, Connection $connection): Generator => yield [
                'nodes' => $nodes,
                'totalCount' => count($nodes),
            ],
        );

        return new FetchPullRequestsMergedCommand($paginator, $this->store, $this->loader());
    }
}
