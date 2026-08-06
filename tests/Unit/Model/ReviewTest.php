<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Review;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Review::class)]
final class ReviewTest extends TestCase
{
    public function testAReviewerIsKeptOnceOnTheirFirstReview(): void
    {
        $reviews = Review::fromGraphQLNodes([
            ['author' => ['login' => 'pamil'], 'submittedAt' => '2026-01-06T10:00:00Z'],
            ['author' => ['login' => 'pamil'], 'submittedAt' => '2026-01-07T10:00:00Z'],
            ['author' => ['login' => 'Zales0123'], 'submittedAt' => '2026-01-08T10:00:00Z'],
        ]);

        self::assertCount(2, $reviews);
        self::assertSame('2026-01-06T10:00:00Z', $reviews[0]->submittedAt);
        self::assertSame('Zales0123', $reviews[1]->reviewer->login);
    }

    public function testAReviewFromADeletedAccountIsDropped(): void
    {
        $reviews = Review::fromGraphQLNodes([
            ['author' => null, 'submittedAt' => '2026-01-06T10:00:00Z'],
            ['submittedAt' => '2026-01-06T10:00:00Z'],
        ]);

        self::assertSame([], $reviews);
    }

    public function testItIgnoresASubmissionDateThatIsNotText(): void
    {
        $reviews = Review::fromGraphQLNodes([['author' => ['login' => 'pamil'], 'submittedAt' => 42]]);

        self::assertNull($reviews[0]->submittedAt);
    }

    public function testItReadsBackWhatItStored(): void
    {
        $stored = Review::fromGraphQLNodes([
            ['author' => ['login' => 'pamil', 'name' => 'Paweł', 'avatarUrl' => 'a', 'url' => 'h'],
                'submittedAt' => '2026-01-06T10:00:00Z'],
        ])[0]->toArray();

        self::assertSame([$stored], array_map(
            static fn (Review $review): array => $review->toArray(),
            Review::fromStoredNodes([$stored]),
        ));
    }

    public function testItSkipsStoredNodesThatAreNotObjects(): void
    {
        $reviews = Review::fromStoredNodes(['oops', null, ['login' => 'pamil', 'submittedAt' => 42]]);

        self::assertCount(1, $reviews);
        self::assertSame('pamil', $reviews[0]->reviewer->login);
        self::assertNull($reviews[0]->submittedAt);
    }
}
