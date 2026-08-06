<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Category;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Category::class)]
final class CategoryTest extends TestCase
{
    public function testAFreshCategoryStartsAtZero(): void
    {
        self::assertSame([
            'total' => 0,
            'byYear' => [],
            'repositories' => [],
            'repositoriesByYear' => [],
            'reviews' => 0,
            'issues' => 0,
        ], (new Category())->toArray());
    }

    public function testItRoundTripsThroughStorage(): void
    {
        $stored = [
            'total' => 12,
            'byYear' => ['2026' => 7, '2025' => 5],
            'repositories' => ['Sylius' => 12],
            'repositoriesByYear' => ['Sylius' => ['2026' => 7, '2025' => 5]],
            'reviews' => 3,
            'issues' => 1,
        ];

        self::assertSame($stored, Category::fromArray($stored)->toArray());
    }

    public function testItIgnoresCountersOfTheWrongType(): void
    {
        $category = Category::fromArray([
            'total' => '12',
            'byYear' => 'nope',
            'repositories' => ['Sylius' => null],
            'repositoriesByYear' => 'nope',
        ]);

        self::assertSame(0, $category->total);
        self::assertSame([], $category->byYear);
        self::assertSame(['Sylius' => 0], $category->repositories);
        self::assertSame([], $category->repositoriesByYear);
    }
}
