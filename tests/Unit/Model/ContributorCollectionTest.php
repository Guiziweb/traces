<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Contributor;
use Guiziweb\Traces\Model\ContributorCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContributorCollection::class)]
final class ContributorCollectionTest extends TestCase
{
    public function testItReadsTheDateMarkerApartFromTheContributors(): void
    {
        $collection = ContributorCollection::fromArray([
            'loic425' => ['login' => 'loic425', 'contributions' => 500],
            'updatedAt' => '2026-08-05T07:13:31+00:00',
        ]);

        self::assertCount(1, $collection);
        self::assertSame('2026-08-05T07:13:31+00:00', $collection->updatedAt);
        self::assertSame(500, $collection->get('loic425')?->contributions);
    }

    public function testItIgnoresAScalarEntryThatIsNotTheDateMarker(): void
    {
        $collection = ContributorCollection::fromArray(['generatedBy' => 'traces']);

        self::assertCount(0, $collection);
        self::assertNull($collection->updatedAt);
    }

    public function testItIgnoresADateMarkerOfTheWrongType(): void
    {
        $collection = ContributorCollection::fromArray(['updatedAt' => 12]);

        self::assertNull($collection->updatedAt);
    }

    public function testAnUnknownLoginIsNeitherHeldNorReturned(): void
    {
        $collection = new ContributorCollection();

        self::assertFalse($collection->has('loic425'));
        self::assertNull($collection->get('loic425'));
    }

    public function testItHoldsWhatWasSet(): void
    {
        $collection = new ContributorCollection();
        $collection->set('loic425', new Contributor(['login' => 'loic425']));

        self::assertTrue($collection->has('loic425'));
        self::assertCount(1, $collection);
    }

    public function testItSortsAndFiltersOnAnyMetric(): void
    {
        $collection = new ContributorCollection([
            'pamil' => $this->contributor('pamil', 3),
            'loic425' => $this->contributor('loic425', 9),
            'ghost' => $this->contributor('ghost', 0),
        ]);

        $collection->filter(static fn (Contributor $c): bool => $c->contributions > 0);
        $collection->sortByDesc(static fn (Contributor $c): int => $c->contributions);

        self::assertSame(['loic425', 'pamil'], array_keys(iterator_to_array($collection)));
    }

    public function testItOmitsTheDateMarkerUntilOneIsStamped(): void
    {
        $collection = new ContributorCollection(['loic425' => $this->contributor('loic425', 9)]);

        self::assertArrayNotHasKey('updatedAt', $collection->toArray());

        $collection->updatedAt = '2026-08-05T07:13:31+00:00';

        self::assertSame('2026-08-05T07:13:31+00:00', $collection->toArray()['updatedAt']);
    }

    private function contributor(string $login, int $contributions): Contributor
    {
        $contributor = new Contributor(['login' => $login]);
        $contributor->contributions = $contributions;

        return $contributor;
    }
}
