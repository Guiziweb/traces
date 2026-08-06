<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Generator;
use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Command\FetchIssuesCommand;
use Guiziweb\Traces\Model\IssueMapper;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(FetchIssuesCommand::class)]
final class FetchIssuesCommandTest extends CommandTestCase
{
    public function testItFlattensTheIssuesOfEveryRepository(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin']);

        $tester = $this->execute($this->command([$this->issue(1, 'gsadee', 'Sylius')]));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('2 repositories to scan', $tester->getDisplay());
        self::assertStringContainsString('Issues fetched', $tester->getDisplay());

        $issues = $this->store->read(DataFile::Issues);
        self::assertCount(2, $issues);
        self::assertSame('gsadee', $issues[0]['login']);
        self::assertSame('Sylius', $issues[0]['repository']);
    }

    public function testADeletedAuthorLeavesTheLoginEmpty(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([[
            'number' => 7,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => null,
            'repository' => ['name' => 'Sylius'],
        ]]));

        self::assertNull($this->store->read(DataFile::Issues)[0]['login']);
    }

    public function testItStartsFromAnEmptyFile(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);
        $this->given(DataFile::Issues, [['number' => 99, 'login' => 'stale']]);

        $this->execute($this->command([$this->issue(1, 'gsadee', 'Sylius')]));

        $issues = $this->store->read(DataFile::Issues);
        self::assertCount(1, $issues);
        self::assertSame(1, $issues[0]['number']);
    }

    public function testTheRepositoryOptionNarrowsTheScan(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin', 'Stack']);

        $tester = new CommandTester($this->command([$this->issue(1, 'gsadee', 'Sylius')]));
        $tester->execute(['--config' => $this->configFile, '--repository' => 'Sylius']);

        self::assertStringContainsString('1 repositories to scan', $tester->getDisplay());
    }

    /**
     * @return array<string, mixed>
     */
    private function issue(int $number, string $login, string $repository): array
    {
        return [
            'number' => $number,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => $login, 'name' => $login, 'avatarUrl' => 'a', 'url' => 'h'],
            'repository' => ['name' => $repository],
        ];
    }

    /**
     * @param array<array<string, mixed>> $nodes
     */
    private function command(array $nodes): FetchIssuesCommand
    {
        $paginator = $this->createMock(GraphQLPaginator::class);
        $paginator->method('paginate')->willReturnCallback(
            static fn (string $query, array $variables, Connection $connection): Generator => yield [
                'nodes' => $nodes,
                'totalCount' => count($nodes),
            ],
        );

        return new FetchIssuesCommand($paginator, new IssueMapper(), $this->store, $this->loader());
    }
}
