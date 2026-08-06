<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\NewContributorsAggregator;
use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorCollection;
use Guiziweb\Traces\Model\MergedPullRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NewContributorsAggregator::class)]
final class NewContributorsAggregatorTest extends TestCase
{
    private const CONTRIBUTORS = [
        'updatedAt' => '2026-08-05 07:13:31',
        'loic425' => ['login' => 'loic425', 'name' => 'Loïc', 'avatar_url' => 'a1', 'html_url' => 'h1', 'contributions' => 500],
        'pamil' => ['login' => 'pamil', 'name' => 'Kamil', 'avatar_url' => 'a2', 'html_url' => 'h2', 'contributions' => 120],
        'dependabot' => ['login' => 'dependabot', 'name' => null, 'avatar_url' => '', 'html_url' => '', 'contributions' => 9],
    ];

    private NewContributorsAggregator $aggregator;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->aggregator = new NewContributorsAggregator();
        $this->configuration = new Configuration('Sylius', exclusions: ['dependabot']);
    }

    public function testItKeepsTheEarliestContributionOfEachContributor(): void
    {
        $newcomers = $this->aggregate([
            $this->pullRequest('loic425', '2026-05-01T10:00:00Z'),
            $this->pullRequest('loic425', '2026-01-15T10:00:00Z'),
            $this->pullRequest('loic425', '2026-08-01T10:00:00Z'),
        ]);

        self::assertSame('2026-01-15T10:00:00Z', $newcomers['loic425']['firstContributionAt']);
    }

    public function testItOrdersTheMostRecentNewcomerFirst(): void
    {
        $newcomers = $this->aggregate([
            $this->pullRequest('loic425', '2024-01-01T10:00:00Z'),
            $this->pullRequest('pamil', '2026-01-01T10:00:00Z'),
        ]);

        self::assertSame(['pamil', 'loic425'], array_keys($newcomers));
    }

    public function testItCapsTheListToTheGivenLimit(): void
    {
        $newcomers = $this->aggregate([
            $this->pullRequest('loic425', '2024-01-01T10:00:00Z'),
            $this->pullRequest('pamil', '2026-01-01T10:00:00Z'),
        ], limit: 1);

        self::assertSame(['pamil'], array_keys($newcomers));
    }

    public function testItSkipsExcludedLogins(): void
    {
        $newcomers = $this->aggregate([$this->pullRequest('dependabot', '2026-01-01T10:00:00Z')]);

        self::assertSame([], $newcomers);
    }

    public function testItSkipsAuthorsAbsentFromTheContributors(): void
    {
        $newcomers = $this->aggregate([$this->pullRequest('stranger', '2026-01-01T10:00:00Z')]);

        self::assertSame([], $newcomers);
    }

    public function testItCarriesTheContributorProfile(): void
    {
        $newcomers = $this->aggregate([$this->pullRequest('loic425', '2026-01-01T10:00:00Z')]);

        self::assertSame([
            'login' => 'loic425',
            'name' => 'Loïc',
            'avatar_url' => 'a1',
            'html_url' => 'h1',
            'contributions' => 500,
            'firstContributionAt' => '2026-01-01T10:00:00Z',
        ], $newcomers['loic425']);
    }

    /**
     * @param array<MergedPullRequest> $pullRequests
     *
     * @return array<string, array<string, mixed>>
     */
    private function aggregate(array $pullRequests, int $limit = 10): array
    {
        return $this->aggregator->aggregate(
            $pullRequests,
            ContributorCollection::fromArray(self::CONTRIBUTORS),
            $this->configuration,
            $limit,
        );
    }

    private function pullRequest(string $login, string $mergedAt): MergedPullRequest
    {
        return new MergedPullRequest($login, 'Sylius', substr($mergedAt, 0, 4), $mergedAt);
    }
}
