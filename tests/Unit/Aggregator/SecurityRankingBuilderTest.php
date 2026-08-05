<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Aggregator;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Aggregator\SecurityRankingBuilder;
use PrestaShop\Traces\Config\Configuration;
use Symfony\Component\Clock\MockClock;

#[CoversClass(SecurityRankingBuilder::class)]
final class SecurityRankingBuilderTest extends TestCase
{
    private SecurityRankingBuilder $builder;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->builder = new SecurityRankingBuilder(new MockClock('2026-08-05 07:13:31'));
        $this->configuration = new Configuration('Sylius', exclusions: ['dependabot']);
    }

    public function testItSplitsCreditsBetweenResearchAndRemediation(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [
                ['login' => 'finder', 'type' => 'reporter'],
                ['login' => 'fixer', 'type' => 'remediation_developer'],
            ]),
        ]);

        self::assertSame(['research' => 1, 'remediation' => 0], self::families($items, 'finder'));
        self::assertSame(['research' => 0, 'remediation' => 1], self::families($items, 'fixer'));
    }

    public function testSomeoneCreditedInBothFamiliesCountsOnceInTheTotal(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [
                ['login' => 'both', 'type' => 'reporter'],
                ['login' => 'both', 'type' => 'remediation_developer'],
            ]),
        ]);

        self::assertSame(1, $items[0]['count']);
        self::assertSame(['research' => 1, 'remediation' => 1], self::families($items, 'both'));
    }

    public function testTwoCreditsOfTheSameFamilyOnOneAdvisoryCountOnce(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [
                ['login' => 'finder', 'type' => 'reporter'],
                ['login' => 'finder', 'type' => 'analyst'],
            ]),
        ]);

        self::assertSame(1, $items[0]['count']);
        self::assertSame(1, $items[0]['research']);
    }

    public function testItIgnoresUnknownCreditTypes(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [['login' => 'someone', 'type' => 'sponsor']]),
        ]);

        self::assertSame([], $items);
    }

    public function testItRanksByTotalThenByLogin(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [
                ['login' => 'bbb', 'type' => 'reporter'],
                ['login' => 'aaa', 'type' => 'reporter'],
            ]),
            self::advisory('2025-01-01T00:00:00Z', [['login' => 'ccc', 'type' => 'reporter']]),
            self::advisory('2024-01-01T00:00:00Z', [['login' => 'ccc', 'type' => 'reporter']]),
        ]);

        self::assertSame(['ccc', 'aaa', 'bbb'], array_column($items, 'login'));
        self::assertSame([1, 2, 3], array_column($items, 'rank'));
    }

    public function testItBreaksTotalsDownByPublicationYear(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [['login' => 'finder', 'type' => 'reporter']]),
            self::advisory('2024-01-01T00:00:00Z', [['login' => 'finder', 'type' => 'reporter']]),
        ]);

        self::assertSame(['2026' => 1, '2024' => 1], $items[0]['countByYear']);
    }

    public function testItDropsExcludedLogins(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [
                ['login' => 'dependabot', 'type' => 'reporter'],
                ['login' => 'finder', 'type' => 'reporter'],
            ]),
        ]);

        self::assertSame(['finder'], array_column($items, 'login'));
    }

    public function testItFallsBackToTheCreditIdentity(): void
    {
        $items = $this->build([
            self::advisory('2026-01-01T00:00:00Z', [
                ['login' => 'finder', 'type' => 'reporter', 'avatar_url' => 'https://avatar', 'html_url' => 'https://profile'],
            ]),
        ]);

        self::assertSame('finder', $items[0]['name']);
        self::assertSame('https://avatar', $items[0]['avatar_url']);
        self::assertSame('https://profile', $items[0]['html_url']);
    }

    public function testTheContributorProfileWinsOverTheCreditIdentity(): void
    {
        $ranking = $this->builder->build(
            [self::advisory('2026-01-01T00:00:00Z', [['login' => 'finder', 'type' => 'reporter', 'avatar_url' => 'from-credit']])],
            ['finder' => ['name' => 'The Finder', 'avatar_url' => 'from-profile', 'html_url' => 'h']],
            $this->configuration,
        );

        self::assertSame('The Finder', $ranking['items'][0]['name']);
        self::assertSame('from-profile', $ranking['items'][0]['avatar_url']);
    }

    public function testItStampsTheRankingWithTheInjectedClock(): void
    {
        $ranking = $this->builder->build([], [], $this->configuration);

        self::assertSame('2026-08-05T07:13:31+00:00', $ranking['updatedAt']);
    }

    /**
     * @param array<array<string, mixed>> $advisories
     *
     * @return array<array<string, mixed>>
     */
    private function build(array $advisories): array
    {
        return $this->builder->build($advisories, [], $this->configuration)['items'];
    }

    /**
     * @param array<array<string, mixed>> $credits
     *
     * @return array<string, mixed>
     */
    private static function advisory(string $publishedAt, array $credits): array
    {
        return ['published_at' => $publishedAt, 'credits' => $credits];
    }

    /**
     * @param array<array<string, mixed>> $items
     *
     * @return array{research: int, remediation: int}
     */
    private static function families(array $items, string $login): array
    {
        foreach ($items as $item) {
            if ($item['login'] === $login) {
                return ['research' => $item['research'], 'remediation' => $item['remediation']];
            }
        }

        self::fail(sprintf('%s is not in the ranking', $login));
    }
}
