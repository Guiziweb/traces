<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\CommitsAggregator;
use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\Contributor;
use Guiziweb\Traces\Model\ContributorCollection;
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
        $contributor = $this->aggregator->initialise(['login' => 'loic425'], $this->configuration);

        self::assertSame(['Sylius' => 0, 'SyliusResourceBundle' => 0], $contributor->category('core')->repositories);
        self::assertSame(0, $contributor->category('core')->total);
    }

    public function testItAlwaysProvidesTheFallbackCategory(): void
    {
        $contributor = $this->aggregator->initialise(['login' => 'loic425'], $this->configuration);

        self::assertArrayHasKey('others', $contributor->categories);
    }

    public function testFinalisingDropsRepositoriesNobodyContributedTo(): void
    {
        $contributor = $this->aggregator->initialise(['login' => 'loic425'], $this->configuration);
        $contributor->addCommits('Sylius', 'core', 10);

        $collection = new ContributorCollection(['loic425' => $contributor]);
        $this->aggregator->finalise($collection);

        self::assertSame(['Sylius' => 10], $contributor->category('core')->repositories);
    }

    public function testFinalisingOrdersContributorsByCommits(): void
    {
        $pamil = new Contributor(['login' => 'pamil']);
        $pamil->addCommits('Sylius', 'core', 3);

        $loic = new Contributor(['login' => 'loic425']);
        $loic->addCommits('Sylius', 'core', 9);

        $collection = $this->aggregator->finalise(
            new ContributorCollection(['pamil' => $pamil, 'loic425' => $loic]),
        );

        self::assertSame(['loic425', 'pamil'], array_keys(iterator_to_array($collection)));
    }

    public function testFinalisingStampsTheResultWithTheInjectedClock(): void
    {
        $collection = $this->aggregator->finalise(new ContributorCollection());

        self::assertSame('2026-08-05T07:13:31+00:00', $collection->updatedAt);
    }
}
