<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Aggregator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Aggregator\ContributorAggregator;
use PrestaShop\Traces\Config\Configuration;
use PrestaShop\Traces\Model\MergedPullRequest;

#[CoversClass(ContributorAggregator::class)]
final class ContributorAggregatorTest extends TestCase
{
    private const CONTRIBUTORS = [
        'updatedAt' => '2026-08-05T07:13:31+00:00',
        'loic425' => ['login' => 'loic425', 'contributions' => 500],
        'pamil' => ['login' => 'pamil', 'contributions' => 120],
        'ghost' => ['login' => 'ghost', 'contributions' => 3],
    ];

    private ContributorAggregator $aggregator;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->aggregator = new ContributorAggregator();
        $this->configuration = new Configuration('Sylius', repositoryCategories: [
            'core' => ['Sylius'],
            'tools' => ['.github'],
        ]);
    }

    public function testItCountsMergedPullRequestsPerContributor(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2025'),
            new MergedPullRequest('pamil', 'Sylius', '2026'),
        ]);

        self::assertSame(2, $result['loic425']['mergedPullRequests']);
        self::assertSame(1, $result['pamil']['mergedPullRequests']);
    }

    public function testItBreaksCountsDownByYearMostRecentFirst(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2024'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['2026' => 2, '2024' => 1], $result['loic425']['mergedPullRequestsByYear']);
    }

    public function testItBreaksCountsDownByRepository(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', '.github', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['Sylius' => 2, '.github' => 1], $result['loic425']['repositories']);
    }

    public function testItAccumulatesPerCategory(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', '.github', '2025'),
        ]);

        self::assertSame(1, $result['loic425']['categories']['core']['total']);
        self::assertSame(1, $result['loic425']['categories']['tools']['total']);
        self::assertSame(['2026' => 1], $result['loic425']['categories']['core']['byYear']);
    }

    public function testAnUnknownRepositoryFallsInTheOthersCategory(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'SyliusResourceBundle', '2026')]);

        self::assertSame(1, $result['loic425']['categories']['others']['total']);
    }

    public function testItDropsContributorsWithoutAnyMergedPullRequest(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'Sylius', '2026')]);

        self::assertArrayHasKey('loic425', $result);
        self::assertArrayNotHasKey('pamil', $result);
        self::assertArrayNotHasKey('ghost', $result);
    }

    public function testItRanksContributorsByMergedPullRequests(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('pamil', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['loic425', 'pamil'], array_keys($result));
    }

    public function testItIgnoresPullRequestsFromUnknownAuthors(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('someone-not-listed', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['loic425'], array_keys($result));
    }

    public function testItDropsTheUpdatedAtMarkerFromTheInput(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'Sylius', '2026')]);

        self::assertArrayNotHasKey('updatedAt', $result);
    }

    public function testItPreservesTheContributorProfile(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'Sylius', '2026')]);

        self::assertSame(500, $result['loic425']['contributions']);
    }

    /**
     * @param array<MergedPullRequest> $pullRequests
     *
     * @return array<string, array<string, mixed>>
     */
    private function aggregate(array $pullRequests): array
    {
        return $this->aggregator->aggregate(self::CONTRIBUTORS, $pullRequests, $this->configuration);
    }
}
