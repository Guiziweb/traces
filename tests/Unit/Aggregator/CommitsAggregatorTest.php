<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\CommitsAggregator;
use Guiziweb\Traces\Config\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

#[CoversClass(CommitsAggregator::class)]
final class CommitsAggregatorTest extends TestCase
{
    private CommitsAggregator $aggregator;

    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->aggregator = new CommitsAggregator(new MockClock('2026-08-05 07:13:31'));
        $this->configuration = new Configuration('Sylius', repositoryCategories: [
            'core' => ['Sylius', 'SyliusResourceBundle'],
        ]);
    }

    public function testItStartsEveryKnownRepositoryAtZero(): void
    {
        $profile = $this->aggregator->initialise(['login' => 'loic425'], $this->configuration);

        self::assertSame(['Sylius' => 0, 'SyliusResourceBundle' => 0], $profile['categories']['core']['repositories']);
        self::assertSame(0, $profile['categories']['core']['total']);
    }

    public function testItAlwaysProvidesTheFallbackCategory(): void
    {
        $profile = $this->aggregator->initialise(['login' => 'loic425'], $this->configuration);

        self::assertArrayHasKey('others', $profile['categories']);
    }

    public function testItAccumulatesCommitsAcrossRepositories(): void
    {
        $user = $this->aggregator->initialise(['login' => 'loic425', 'contributions' => 0, 'repositories' => []], $this->configuration);
        $user = $this->aggregator->add($user, 'Sylius', 'core', 10);
        $user = $this->aggregator->add($user, 'SyliusResourceBundle', 'core', 5);

        self::assertSame(15, $user['contributions']);
        self::assertSame(['Sylius' => 10, 'SyliusResourceBundle' => 5], $user['repositories']);
        self::assertSame(15, $user['categories']['core']['total']);
    }

    public function testItCountsAnUnknownRepositoryInTheFallbackCategory(): void
    {
        $user = $this->aggregator->initialise(['login' => 'loic425', 'contributions' => 0, 'repositories' => []], $this->configuration);
        $user = $this->aggregator->add($user, 'SomePlugin', 'others', 3);

        self::assertSame(['SomePlugin' => 3], $user['categories']['others']['repositories']);
    }

    public function testFinalisingDropsRepositoriesNobodyContributedTo(): void
    {
        $user = $this->aggregator->initialise(['login' => 'loic425', 'contributions' => 0, 'repositories' => []], $this->configuration);
        $user = $this->aggregator->add($user, 'Sylius', 'core', 10);

        $finalised = $this->aggregator->finalise(['loic425' => $user]);

        self::assertIsArray($finalised['loic425']);
        self::assertSame(['Sylius' => 10], $finalised['loic425']['categories']['core']['repositories']);
    }

    public function testFinalisingOrdersContributorsByCommits(): void
    {
        $users = $this->aggregator->finalise([
            'pamil' => ['contributions' => 3, 'categories' => []],
            'loic425' => ['contributions' => 9, 'categories' => []],
        ]);

        unset($users['updatedAt']);

        self::assertSame(['loic425', 'pamil'], array_keys($users));
    }

    public function testTheDateMarkerWinsOverAContributorOfTheSameName(): void
    {
        $users = $this->aggregator->finalise([
            'updatedAt' => ['contributions' => 5, 'categories' => []],
        ]);

        self::assertSame('2026-08-05 07:13:31', $users['updatedAt']);
    }

    public function testFinalisingStampsTheResultWithTheInjectedClock(): void
    {
        $users = $this->aggregator->finalise([]);

        self::assertSame('2026-08-05 07:13:31', $users['updatedAt']);
    }
}
