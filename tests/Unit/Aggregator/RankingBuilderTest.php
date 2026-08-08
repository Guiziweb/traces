<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\IdentityResolver;
use Guiziweb\Traces\Aggregator\RankingBuilder;
use Guiziweb\Traces\Config\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

#[CoversClass(RankingBuilder::class)]
#[CoversClass(IdentityResolver::class)]
final class RankingBuilderTest extends TestCase
{
    private RankingBuilder $builder;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->builder = new RankingBuilder(new IdentityResolver(), new MockClock('2026-08-05 07:13:31'));
        $this->configuration = new Configuration('Sylius', exclusions: ['dependabot']);
    }

    public function testItRanksByCountThenByLogin(): void
    {
        $ranking = $this->build(['pamil' => 5, 'loic425' => 9, 'aaa' => 5]);

        self::assertSame(['loic425', 'aaa', 'pamil'], array_column($ranking['items'], 'login'));
        self::assertSame([1, 2, 3], array_column($ranking['items'], 'rank'));
    }

    public function testItDropsZeroCounts(): void
    {
        $ranking = $this->build(['loic425' => 3, 'ghost' => 0]);

        self::assertSame(['loic425'], array_column($ranking['items'], 'login'));
    }

    public function testItDropsExcludedLogins(): void
    {
        $ranking = $this->build(['dependabot' => 99, 'loic425' => 3]);

        self::assertSame(['loic425'], array_column($ranking['items'], 'login'));
        self::assertSame([1], array_column($ranking['items'], 'rank'));
    }

    public function testItStampsTheRankingWithTheInjectedClock(): void
    {
        $ranking = $this->build(['loic425' => 1]);

        self::assertSame('2026-08-05T07:13:31+00:00', $ranking['updatedAt']);
    }

    public function testItPrefersTheContributorProfileOverSeenIdentities(): void
    {
        $ranking = $this->builder->build(
            ['loic425' => 1],
            [],
            ['loic425' => ['login' => 'loic425', 'name' => 'Loïc Frémont', 'avatar_url' => 'a', 'html_url' => 'h']],
            ['loic425' => ['name' => 'seen elsewhere', 'avatar_url' => 'x', 'html_url' => 'y']],
            $this->configuration,
        );

        self::assertSame('Loïc Frémont', $ranking['items'][0]['name']);
    }

    public function testItFallsBackToAGithubProfileUrl(): void
    {
        $ranking = $this->build(['someone' => 1]);

        self::assertSame('someone', $ranking['items'][0]['name']);
        self::assertSame('https://github.com/someone', $ranking['items'][0]['html_url']);
    }

    public function testItRanksALoginMadeOfDigitsOnly(): void
    {
        $ranking = $this->build(['107142' => 5, 'someone' => 2]);

        self::assertSame('107142', $ranking['items'][0]['login']);
        self::assertSame('https://github.com/107142', $ranking['items'][0]['html_url']);
    }

    /**
     * @param array<array-key, int> $counts
     *
     * @return array{updatedAt: string, items: array<array<string, mixed>>}
     */
    private function build(array $counts): array
    {
        return $this->builder->build($counts, [], [], [], $this->configuration);
    }
}
