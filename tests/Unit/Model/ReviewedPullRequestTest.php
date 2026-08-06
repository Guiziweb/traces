<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Person;
use Guiziweb\Traces\Model\Review;
use Guiziweb\Traces\Model\ReviewedPullRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReviewedPullRequest::class)]
#[CoversClass(Review::class)]
#[CoversClass(Person::class)]
final class ReviewedPullRequestTest extends TestCase
{
    public function testItReadsAGraphqlNode(): void
    {
        $pullRequest = ReviewedPullRequest::fromGraphQL([
            'number' => 42,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'gsadee', 'name' => 'Grzegorz', 'avatarUrl' => 'a', 'url' => 'h'],
            'reviews' => ['nodes' => [
                ['submittedAt' => '2026-01-06T10:00:00Z', 'author' => ['login' => 'pamil']],
            ]],
        ], 'Sylius');

        self::assertSame(42, $pullRequest->number);
        self::assertSame('gsadee', $pullRequest->author->login);
        self::assertSame('Grzegorz', $pullRequest->author->name);
        self::assertSame('Sylius', $pullRequest->repository);
        self::assertSame('pamil', $pullRequest->reviews[0]->reviewer->login);
    }

    public function testADeletedAuthorLeavesEveryFieldNull(): void
    {
        $pullRequest = ReviewedPullRequest::fromGraphQL(['number' => 42, 'author' => null], 'Sylius');

        self::assertNull($pullRequest->author->login);
        self::assertNull($pullRequest->author->name);
        self::assertNull($pullRequest->createdAt);
    }

    public function testAMalformedNodeFallsBackToSaneValues(): void
    {
        $pullRequest = ReviewedPullRequest::fromGraphQL([
            'number' => 'not an int',
            'createdAt' => 42,
            'author' => 'not an array',
            'reviews' => 'not an array',
        ], 'Sylius');

        self::assertSame(0, $pullRequest->number);
        self::assertNull($pullRequest->createdAt);
        self::assertSame([], $pullRequest->reviews);
    }

    public function testAReviewerIsKeptOnceOnTheirFirstReview(): void
    {
        $reviews = Review::fromGraphQLNodes([
            ['submittedAt' => '2026-01-06T10:00:00Z', 'author' => ['login' => 'pamil']],
            ['submittedAt' => '2026-01-07T10:00:00Z', 'author' => ['login' => 'pamil']],
            ['submittedAt' => '2026-01-08T10:00:00Z', 'author' => ['login' => 'Zales0123']],
        ]);

        self::assertSame(['pamil', 'Zales0123'], array_map(
            static fn (Review $review): ?string => $review->reviewer->login,
            $reviews,
        ));
        self::assertSame('2026-01-06T10:00:00Z', $reviews[0]->submittedAt);
    }

    public function testAReviewWithoutAnAuthorIsSkipped(): void
    {
        $reviews = Review::fromGraphQLNodes([
            ['submittedAt' => '2026-01-06T10:00:00Z', 'author' => null],
            ['submittedAt' => '2026-01-07T10:00:00Z'],
            ['submittedAt' => '2026-01-08T10:00:00Z', 'author' => ['login' => 'pamil']],
        ]);

        self::assertCount(1, $reviews);
    }

    public function testAReviewWithAnUnusableDateKeepsItsReviewer(): void
    {
        $reviews = Review::fromGraphQLNodes([['submittedAt' => 42, 'author' => ['login' => 'pamil']]]);

        self::assertSame('pamil', $reviews[0]->reviewer->login);
        self::assertNull($reviews[0]->submittedAt);
    }

    public function testItKeepsTheStoredShape(): void
    {
        $stored = ReviewedPullRequest::fromGraphQL([
            'number' => 42,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'gsadee', 'name' => 'Grzegorz', 'avatarUrl' => 'a', 'url' => 'h'],
            'reviews' => ['nodes' => [['submittedAt' => '2026-01-06T10:00:00Z', 'author' => ['login' => 'pamil']]]],
        ], 'Sylius')->toArray();

        self::assertSame([
            'login' => 'gsadee',
            'name' => 'Grzegorz',
            'avatar_url' => 'a',
            'html_url' => 'h',
            'number' => 42,
            'repository' => 'Sylius',
            'createdAt' => '2026-01-05T10:00:00Z',
            'reviewers' => [[
                'login' => 'pamil',
                'name' => null,
                'avatar_url' => null,
                'html_url' => null,
                'submittedAt' => '2026-01-06T10:00:00Z',
            ]],
        ], $stored);
    }

    public function testItReadsBackWhatItStored(): void
    {
        $stored = ReviewedPullRequest::fromGraphQL([
            'number' => 42,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'gsadee', 'name' => 'Grzegorz', 'avatarUrl' => 'a', 'url' => 'h'],
            'reviews' => ['nodes' => [['submittedAt' => '2026-01-06T10:00:00Z', 'author' => ['login' => 'pamil']]]],
        ], 'Sylius')->toArray();

        self::assertSame($stored, ReviewedPullRequest::fromStored($stored)->toArray());
    }

    public function testAStoredEntryWithUnusableFieldsFallsBackToEmptyValues(): void
    {
        $pullRequest = ReviewedPullRequest::fromStored([
            'number' => 'forty-two',
            'repository' => 42,
            'createdAt' => 42,
            'reviewers' => 'nope',
        ]);

        self::assertSame(0, $pullRequest->number);
        self::assertSame('', $pullRequest->repository);
        self::assertNull($pullRequest->createdAt);
        self::assertSame([], $pullRequest->reviews);
    }
}
