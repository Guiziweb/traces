<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\ActivityAggregator;
use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ActivityAggregator::class)]
final class ActivityAggregatorTest extends TestCase
{
    private ActivityAggregator $aggregator;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->aggregator = new ActivityAggregator();
        $this->configuration = new Configuration('Sylius', repositoryCategories: [
            'core' => ['Sylius'],
            'tools' => ['.github'],
        ]);
    }

    public function testItCountsOpenedPullRequestsPerAuthor(): void
    {
        $activity = $this->aggregator->aggregate([
            ['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => []],
            ['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2025-06-01T10:00:00Z', 'reviewers' => []],
            ['login' => 'pamil', 'repository' => 'Sylius', 'createdAt' => '2026-02-01T10:00:00Z', 'reviewers' => []],
        ], [], $this->configuration);

        self::assertSame(['loic425' => 2, 'pamil' => 1], $activity['pullRequestsOpened']->totals);
        self::assertSame(['2026' => 1, '2025' => 1], $activity['pullRequestsOpened']->byYear['loic425']);
    }

    public function testItCountsReviewsForTheReviewer(): void
    {
        $activity = $this->aggregator->aggregate([
            ['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
                ['login' => 'Zales0123', 'submittedAt' => '2026-01-07T10:00:00Z'],
            ]],
        ], [], $this->configuration);

        self::assertSame(['pamil' => 1, 'Zales0123' => 1], $activity['reviews']->totals);
    }

    public function testItSkipsSelfReviews(): void
    {
        $activity = $this->aggregator->aggregate([
            ['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'loic425', 'submittedAt' => '2026-01-06T10:00:00Z'],
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ]],
        ], [], $this->configuration);

        self::assertSame(['pamil' => 1], $activity['reviews']->totals);
    }

    public function testAReviewCountsEvenWhenThePullRequestAuthorIsGone(): void
    {
        $activity = $this->aggregator->aggregate([
            ['login' => null, 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ]],
        ], [], $this->configuration);

        self::assertSame(['pamil' => 1], $activity['reviews']->totals);
        self::assertSame([], $activity['pullRequestsOpened']->totals);
    }

    public function testItCountsOpenedIssues(): void
    {
        $activity = $this->aggregator->aggregate([], [
            ['login' => 'pamil', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z'],
            ['login' => 'pamil', 'repository' => 'Sylius', 'createdAt' => '2026-02-05T10:00:00Z'],
        ], $this->configuration);

        self::assertSame(['pamil' => 2], $activity['issuesOpened']->totals);
        self::assertSame(['2026' => 2], $activity['issuesOpened']->byYear['pamil']);
    }

    public function testAnIssueWithoutAnAuthorIsSkipped(): void
    {
        $activity = $this->aggregator->aggregate([], [
            ['login' => null, 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z'],
            ['login' => 'pamil', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z'],
        ], $this->configuration);

        self::assertSame(['pamil' => 1], $activity['issuesOpened']->totals);
    }

    public function testItSplitsReviewsAndIssuesPerCategory(): void
    {
        $activity = $this->aggregator->aggregate([
            ['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ]],
            ['login' => 'loic425', 'repository' => '.github', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ]],
        ], [
            ['login' => 'pamil', 'repository' => '.github', 'createdAt' => '2026-01-05T10:00:00Z'],
        ], $this->configuration);

        self::assertSame(['core' => 1, 'tools' => 1], $activity['reviews']->categoriesOf('pamil'));
        self::assertSame(['tools' => 1], $activity['issuesOpened']->categoriesOf('pamil'));
    }

    public function testItSplitsReviewsAndIssuesPerRepository(): void
    {
        $activity = $this->aggregator->aggregate([
            ['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ]],
        ], [
            ['login' => 'pamil', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z'],
            ['login' => 'pamil', 'repository' => '.github', 'createdAt' => '2026-01-05T10:00:00Z'],
        ], $this->configuration);

        self::assertSame(['Sylius' => 1], $activity['reviews']->repositoriesOf('pamil'));
        self::assertSame(['Sylius' => 1, '.github' => 1], $activity['issuesOpened']->repositoriesOf('pamil'));
    }

    public function testAnUncategorisedRepositoryFallsBack(): void
    {
        $activity = $this->aggregator->aggregate([], [
            ['login' => 'pamil', 'repository' => 'Unknown', 'createdAt' => '2026-01-05T10:00:00Z'],
            ['login' => 'pamil', 'createdAt' => '2026-01-05T10:00:00Z'],
        ], $this->configuration);

        self::assertSame([Configuration::FALLBACK_CATEGORY => 2], $activity['issuesOpened']->categoriesOf('pamil'));
    }

    public function testItEnrichesContributorsWithTheirActivity(): void
    {
        $activity = $this->aggregator->aggregate(
            [['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z', 'reviewers' => [
                ['login' => 'pamil', 'submittedAt' => '2026-01-06T10:00:00Z'],
            ]]],
            [['login' => 'loic425', 'repository' => 'Sylius', 'createdAt' => '2026-01-05T10:00:00Z']],
            $this->configuration,
        );

        $contributors = $this->aggregator->enrich(ContributorCollection::fromArray([
            'loic425' => ['login' => 'loic425', 'categories' => ['core' => ['total' => 3], 'tools' => ['total' => 0]]],
            'unknown' => ['login' => 'unknown'],
            'updatedAt' => '2026-08-05T07:13:31+00:00',
        ]), $activity);

        $loic = $contributors->get('loic425');
        $unknown = $contributors->get('unknown');

        self::assertNotNull($loic);
        self::assertNotNull($unknown);

        self::assertSame(1, $loic->pullRequestsOpened);
        self::assertSame(1, $loic->issuesOpened);
        self::assertSame(0, $loic->reviews);
        self::assertSame(0, $unknown->pullRequestsOpened);
        self::assertSame('2026-08-05T07:13:31+00:00', $contributors->updatedAt);

        self::assertSame(3, $loic->category('core')->total);
        self::assertSame(1, $loic->category('core')->issues);
        self::assertSame(0, $loic->category('core')->reviews);
        self::assertSame(0, $loic->category('tools')->issues);
        self::assertSame(['Sylius' => 1], $loic->issuesOpenedByRepository);
        self::assertSame([], $unknown->issuesOpenedByRepository);
    }
}
