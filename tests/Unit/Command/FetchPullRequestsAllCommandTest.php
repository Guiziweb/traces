<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Generator;
use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Command\FetchPullRequestsAllCommand;
use Guiziweb\Traces\Model\ReviewedPullRequestMapper;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(FetchPullRequestsAllCommand::class)]
final class FetchPullRequestsAllCommandTest extends CommandTestCase
{
    public function testItRecordsTheRepositoryOfEveryPullRequest(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $tester = $this->execute($this->command([$this->pullRequest('gsadee', ['pamil'])]));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Pull requests fetched', $tester->getDisplay());

        $pullRequests = $this->store->read(DataFile::PullRequestsAll);
        self::assertSame('Sylius', $pullRequests[0]['repository']);
        self::assertSame('gsadee', $pullRequests[0]['login']);
    }

    public function testItKeepsTheReviewers(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([$this->pullRequest('gsadee', ['pamil', 'Zales0123'])]));

        $reviewers = $this->store->read(DataFile::PullRequestsAll)[0]['reviewers'];
        self::assertSame(['pamil', 'Zales0123'], array_column($reviewers, 'login'));
    }

    public function testItScansEveryRepository(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin', 'Stack']);

        $tester = $this->execute($this->command([$this->pullRequest('gsadee', [])]));

        self::assertStringContainsString('3 repositories to scan', $tester->getDisplay());
        self::assertCount(3, $this->store->read(DataFile::PullRequestsAll));
    }

    public function testTheRepositoryOptionNarrowsTheScan(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin', 'Stack']);

        $tester = new CommandTester($this->command([$this->pullRequest('gsadee', [])]));
        $tester->execute(['--config' => $this->configFile, '--repository' => 'Sylius']);

        self::assertStringContainsString('1 repositories to scan', $tester->getDisplay());
    }

    /**
     * @param array<string> $reviewers
     *
     * @return array<string, mixed>
     */
    private function pullRequest(string $login, array $reviewers): array
    {
        return [
            'number' => 42,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => $login, 'name' => $login, 'avatarUrl' => 'a', 'url' => 'h'],
            'reviews' => ['nodes' => array_map(
                static fn (string $reviewer): array => [
                    'submittedAt' => '2026-01-06T10:00:00Z',
                    'author' => ['login' => $reviewer, 'name' => $reviewer, 'avatarUrl' => 'a', 'url' => 'h'],
                ],
                $reviewers,
            )],
        ];
    }

    /**
     * @param array<array<string, mixed>> $nodes
     */
    private function command(array $nodes): FetchPullRequestsAllCommand
    {
        $paginator = $this->createMock(GraphQLPaginator::class);
        $paginator->method('paginate')->willReturnCallback(
            static fn (string $query, array $variables, Connection $connection): Generator => yield [
                'nodes' => $nodes,
                'totalCount' => count($nodes),
            ],
        );

        return new FetchPullRequestsAllCommand(
            $paginator,
            new ReviewedPullRequestMapper(),
            $this->store,
            $this->loader(),
        );
    }
}
