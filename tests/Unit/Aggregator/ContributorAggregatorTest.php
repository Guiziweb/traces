<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\ContributorAggregator;
use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\MergedPullRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

#[CoversClass(ContributorAggregator::class)]
final class ContributorAggregatorTest extends TestCase
{
    private const CONTRIBUTORS = [
        'updatedAt' => '2020-01-01T00:00:00+00:00',
        'loic425' => ['login' => 'loic425', 'contributions' => 500],
        'pamil' => ['login' => 'pamil', 'contributions' => 120],
        'ghost' => ['login' => 'ghost', 'contributions' => 3],
    ];

    private ContributorAggregator $aggregator;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->aggregator = new ContributorAggregator(new MockClock('2026-08-05 07:13:31'));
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

        self::assertSame(2, $result->get('loic425')?->mergedPullRequests);
        self::assertSame(1, $result->get('pamil')?->mergedPullRequests);
    }

    public function testItBreaksCountsDownByYearMostRecentFirst(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2024'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['2026' => 2, '2024' => 1], $result->get('loic425')?->mergedPullRequestsByYear);
    }

    public function testItBreaksCountsDownByRepository(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', '.github', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['Sylius' => 2, '.github' => 1], $result->get('loic425')?->repositories);
    }

    public function testItAccumulatesPerCategory(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', '.github', '2025'),
        ]);

        $contributor = $result->get('loic425');

        self::assertNotNull($contributor);
        self::assertSame(1, $contributor->category('core')->total);
        self::assertSame(1, $contributor->category('tools')->total);
        self::assertSame(['2026' => 1], $contributor->category('core')->byYear);
    }

    public function testAnUnknownRepositoryFallsInTheOthersCategory(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'SyliusResourceBundle', '2026')]);

        self::assertSame(1, $result->get('loic425')?->category('others')->total);
    }

    public function testItDropsContributorsWithoutAnyMergedPullRequest(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'Sylius', '2026')]);

        self::assertTrue($result->has('loic425'));
        self::assertFalse($result->has('pamil'));
        self::assertFalse($result->has('ghost'));
    }

    public function testItRanksContributorsByMergedPullRequests(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('pamil', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['loic425', 'pamil'], array_keys(iterator_to_array($result)));
    }

    public function testItIgnoresPullRequestsFromUnknownAuthors(): void
    {
        $result = $this->aggregate([
            new MergedPullRequest('someone-not-listed', 'Sylius', '2026'),
            new MergedPullRequest('loic425', 'Sylius', '2026'),
        ]);

        self::assertSame(['loic425'], array_keys(iterator_to_array($result)));
    }

    public function testItRestampsTheResultWithTheInjectedClock(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'Sylius', '2026')]);

        self::assertSame('2026-08-05T07:13:31+00:00', $result->updatedAt);
    }

    public function testItPreservesTheContributorProfile(): void
    {
        $result = $this->aggregate([new MergedPullRequest('loic425', 'Sylius', '2026')]);

        self::assertSame(500, $result->get('loic425')?->contributions);
    }

    /**
     * @param array<MergedPullRequest> $pullRequests
     */
    private function aggregate(array $pullRequests): ContributorCollection
    {
        return $this->aggregator->aggregate(
            ContributorCollection::fromArray(self::CONTRIBUTORS),
            $pullRequests,
            $this->configuration,
        );
    }
}
