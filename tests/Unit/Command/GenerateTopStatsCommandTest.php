<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Aggregator\ActivityAggregator;
use Guiziweb\Traces\Aggregator\IdentityResolver;
use Guiziweb\Traces\Aggregator\RankingBuilder;
use Guiziweb\Traces\Command\GenerateTopStatsCommand;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\MockClock;

#[CoversClass(GenerateTopStatsCommand::class)]
final class GenerateTopStatsCommandTest extends CommandTestCase
{
    public function testItBuildsTheThreeLeaderboards(): void
    {
        $this->givenActivity();

        $tester = $this->execute($this->command());

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Top stats generated', $tester->getDisplay());

        self::assertSame(['pamil'], array_column($this->store->read(DataFile::TopReviewers)['items'], 'login'));
        self::assertSame(['gsadee'], array_column($this->store->read(DataFile::TopIssues)['items'], 'login'));
        self::assertSame(['gsadee'], array_column($this->store->read(DataFile::TopPullRequests)['items'], 'login'));
    }

    public function testItEnrichesTheContributorsWithTheirActivity(): void
    {
        $this->givenActivity();

        $this->execute($this->command());

        $gsadee = $this->store->read(DataFile::ContributorsPullRequests)['gsadee'];
        self::assertSame(0, $gsadee['reviews']);
        self::assertSame(1, $gsadee['issuesOpened']);
        self::assertSame(1, $gsadee['pullRequestsOpened']);
        self::assertSame(['Sylius' => 1], $gsadee['issuesOpenedByRepository']);
    }

    public function testItSplitsTheActivityPerCategory(): void
    {
        $this->givenActivity();

        $this->execute($this->command());

        $categories = $this->store->read(DataFile::ContributorsPullRequests)['gsadee']['categories'];
        self::assertSame(1, $categories['core']['issues']);
        self::assertSame(0, $categories['plugins']['issues']);
    }

    private function givenActivity(): void
    {
        $this->given(DataFile::ContributorsPullRequests, [
            'gsadee' => ['login' => 'gsadee', 'categories' => ['core' => ['total' => 1], 'plugins' => ['total' => 0]]],
            'pamil' => ['login' => 'pamil', 'categories' => ['core' => ['total' => 0], 'plugins' => ['total' => 0]]],
        ]);
        $this->given(DataFile::PullRequestsAll, [[
            'number' => 1,
            'login' => 'gsadee',
            'name' => 'Grzegorz',
            'avatar_url' => 'a',
            'html_url' => 'h',
            'repository' => 'Sylius',
            'createdAt' => '2026-01-05T10:00:00Z',
            'reviewers' => [
                ['login' => 'pamil', 'name' => 'Paweł', 'avatar_url' => 'a', 'html_url' => 'h', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ],
        ]]);
        $this->given(DataFile::Issues, [[
            'number' => 2,
            'login' => 'gsadee',
            'name' => 'Grzegorz',
            'avatar_url' => 'a',
            'html_url' => 'h',
            'repository' => 'Sylius',
            'createdAt' => '2026-02-01T10:00:00Z',
        ]]);
    }

    private function command(): GenerateTopStatsCommand
    {
        $identityResolver = new IdentityResolver();

        return new GenerateTopStatsCommand(
            new ActivityAggregator(),
            $identityResolver,
            new RankingBuilder($identityResolver, new MockClock()),
            $this->store,
            $this->loader(),
        );
    }
}
