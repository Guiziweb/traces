<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Contributor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Contributor::class)]
final class ContributorTest extends TestCase
{
    public function testItAccumulatesCommitsAcrossRepositories(): void
    {
        $contributor = new Contributor(['login' => 'loic425']);
        $contributor->addCommits('Sylius', 'core', 10);
        $contributor->addCommits('SyliusResourceBundle', 'core', 5);

        self::assertSame(15, $contributor->contributions);
        self::assertSame(['Sylius' => 10, 'SyliusResourceBundle' => 5], $contributor->repositories);
        self::assertSame(15, $contributor->category('core')->total);
    }

    public function testItCountsMergedPullRequestsPerRepositoryAndYear(): void
    {
        $contributor = new Contributor(['login' => 'loic425']);
        $contributor->addMergedPullRequest('Sylius', 'core', '2026');
        $contributor->addMergedPullRequest('Sylius', 'core', '2025');

        self::assertSame(2, $contributor->mergedPullRequests);
        self::assertSame(['2026' => 1, '2025' => 1], $contributor->mergedPullRequestsByYear);
        self::assertSame(['Sylius' => 2], $contributor->repositories);
        self::assertSame(['Sylius' => ['2026' => 1, '2025' => 1]], $contributor->repositoriesByYear);
        self::assertSame(['Sylius' => 2], $contributor->category('core')->repositories);
    }

    public function testResettingKeepsTheCategoriesButClearsTheirCounters(): void
    {
        $contributor = new Contributor(['login' => 'loic425']);
        $contributor->addMergedPullRequest('Sylius', 'core', '2026');

        $contributor->resetPullRequests();

        self::assertSame(0, $contributor->mergedPullRequests);
        self::assertSame([], $contributor->mergedPullRequestsByYear);
        self::assertSame([], $contributor->repositories);
        self::assertSame([], $contributor->repositoriesByYear);
        self::assertArrayHasKey('core', $contributor->categories);
        self::assertSame(0, $contributor->category('core')->total);
    }

    public function testOpeningCategoriesNeverOverwritesAnExistingOne(): void
    {
        $contributor = new Contributor(['login' => 'loic425']);
        $contributor->addCommits('Sylius', 'core', 10);

        $contributor->openCategories(['core', 'plugins']);

        self::assertSame(10, $contributor->category('core')->total);
        self::assertSame(0, $contributor->category('plugins')->total);
    }

    public function testItDropsRepositoriesNobodyContributedTo(): void
    {
        $contributor = new Contributor(['login' => 'loic425']);
        $contributor->category('core')->repositories = ['Sylius' => 3, 'SyliusResourceBundle' => 0];

        $contributor->dropEmptyRepositories();

        self::assertSame(['Sylius' => 3], $contributor->category('core')->repositories);
    }

    public function testItRoundTripsThroughStorage(): void
    {
        $contributor = new Contributor(['login' => 'loic425', 'name' => 'Loïc']);
        $contributor->addCommits('Sylius', 'core', 10);
        $contributor->addMergedPullRequest('Sylius', 'core', '2026');
        $contributor->reviews = 4;
        $contributor->reviewsByRepository = ['Sylius' => 4];
        $contributor->issuesOpened = 2;
        $contributor->pullRequestsOpened = 7;

        $restored = Contributor::fromArray($contributor->toArray());

        self::assertSame($contributor->toArray(), $restored->toArray());
        self::assertSame(['login' => 'loic425', 'name' => 'Loïc'], $restored->profile);
    }

    public function testItReadsAnEmptyEntryWithoutFailing(): void
    {
        $contributor = Contributor::fromArray([]);

        self::assertSame(0, $contributor->contributions);
        self::assertSame([], $contributor->categories);
        self::assertSame([], $contributor->reviewsByYear);
    }

    public function testItIgnoresCountersOfTheWrongType(): void
    {
        $contributor = Contributor::fromArray([
            'login' => 'loic425',
            'contributions' => 'many',
            'repositories' => 'none',
            'repositoriesByYear' => ['Sylius' => 'nope'],
            'categories' => ['core' => 'nope'],
        ]);

        self::assertSame(0, $contributor->contributions);
        self::assertSame([], $contributor->repositories);
        self::assertSame(['Sylius' => []], $contributor->repositoriesByYear);
        self::assertSame(0, $contributor->category('core')->total);
        self::assertSame(['login' => 'loic425'], $contributor->profile);
    }
}
