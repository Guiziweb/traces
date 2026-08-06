<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Aggregator\NewContributorsAggregator;
use Guiziweb\Traces\Command\GenerateNewContributorsCommand;
use Guiziweb\Traces\Model\MergedPullRequestMapper;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(GenerateNewContributorsCommand::class)]
final class GenerateNewContributorsCommandTest extends CommandTestCase
{
    public function testItKeepsTheMostRecentNewcomersFirst(): void
    {
        $this->given(DataFile::Contributors, [
            'early' => ['login' => 'early'],
            'late' => ['login' => 'late'],
        ]);
        $this->given(DataFile::PullRequests, ['pullRequests' => [
            $this->pullRequest('early', '2024-01-01T10:00:00Z'),
            $this->pullRequest('late', '2026-06-01T10:00:00Z'),
        ]]);

        $tester = $this->generate(10);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('2 newcomers picked among 2 contributors', $tester->getDisplay());
        self::assertSame(['late', 'early'], array_column($this->store->read(DataFile::NewContributors), 'login'));
    }

    public function testItHonoursTheLimit(): void
    {
        $this->given(DataFile::Contributors, ['a' => ['login' => 'a'], 'b' => ['login' => 'b']]);
        $this->given(DataFile::PullRequests, ['pullRequests' => [
            $this->pullRequest('a', '2026-01-01T10:00:00Z'),
            $this->pullRequest('b', '2026-02-01T10:00:00Z'),
        ]]);

        $this->generate(1);

        self::assertCount(1, $this->store->read(DataFile::NewContributors));
    }

    public function testItIgnoresAuthorsAbsentFromTheContributors(): void
    {
        $this->given(DataFile::Contributors, ['known' => ['login' => 'known']]);
        $this->given(DataFile::PullRequests, ['pullRequests' => [
            $this->pullRequest('known', '2026-01-01T10:00:00Z'),
            $this->pullRequest('stranger', '2026-02-01T10:00:00Z'),
        ]]);

        $this->generate(10);

        self::assertSame(['known'], array_column($this->store->read(DataFile::NewContributors), 'login'));
    }

    /**
     * @return array<string, mixed>
     */
    private function pullRequest(string $login, string $mergedAt): array
    {
        return [
            'state' => 'MERGED',
            'author' => ['login' => $login],
            'repository' => ['name' => 'Sylius'],
            'mergedAt' => $mergedAt,
        ];
    }

    private function generate(int $limit): CommandTester
    {
        $command = new GenerateNewContributorsCommand(
            new MergedPullRequestMapper(),
            new NewContributorsAggregator(),
            $this->store,
            $this->loader(),
        );

        $tester = new CommandTester($command);
        $tester->execute(['--config' => $this->configFile, '--limitNew' => (string) $limit]);

        return $tester;
    }
}
