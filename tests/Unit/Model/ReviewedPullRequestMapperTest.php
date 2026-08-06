<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\IssueMapper;
use Guiziweb\Traces\Model\ReviewedPullRequestMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReviewedPullRequestMapper::class)]
#[CoversClass(IssueMapper::class)]
final class ReviewedPullRequestMapperTest extends TestCase
{
    private ReviewedPullRequestMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ReviewedPullRequestMapper();
    }

    public function testItFlattensTheAuthor(): void
    {
        $pullRequest = $this->mapper->fromNode([
            'number' => 42,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'loic425', 'name' => 'Loïc Frémont', 'avatarUrl' => 'a', 'url' => 'u'],
            'reviews' => ['nodes' => []],
        ], 'Sylius');

        self::assertSame(42, $pullRequest['number']);
        self::assertSame('loic425', $pullRequest['login']);
        self::assertSame('Loïc Frémont', $pullRequest['name']);
        self::assertSame('a', $pullRequest['avatar_url']);
        self::assertSame('u', $pullRequest['html_url']);
        self::assertSame('Sylius', $pullRequest['repository']);
    }

    public function testADeletedAuthorLeavesNullFields(): void
    {
        $pullRequest = $this->mapper->fromNode([
            'number' => 42,
            'author' => null,
            'reviews' => ['nodes' => []],
        ], 'Sylius');

        self::assertNull($pullRequest['login']);
        self::assertNull($pullRequest['name']);
    }

    public function testAReviewerIsKeptOnceOnTheirFirstReview(): void
    {
        $pullRequest = $this->mapper->fromNode([
            'number' => 42,
            'author' => ['login' => 'loic425'],
            'reviews' => ['nodes' => [
                ['submittedAt' => '2026-01-06T10:00:00Z', 'author' => ['login' => 'pamil']],
                ['submittedAt' => '2026-01-07T10:00:00Z', 'author' => ['login' => 'pamil']],
                ['submittedAt' => '2026-01-08T10:00:00Z', 'author' => ['login' => 'Zales0123']],
            ]],
        ], 'Sylius');

        self::assertSame(['pamil', 'Zales0123'], array_column($pullRequest['reviewers'], 'login'));
        self::assertSame('2026-01-06T10:00:00Z', $pullRequest['reviewers'][0]['submittedAt']);
    }

    public function testItSkipsReviewsWithoutAnAuthor(): void
    {
        $pullRequest = $this->mapper->fromNode([
            'number' => 42,
            'author' => ['login' => 'loic425'],
            'reviews' => ['nodes' => [
                ['submittedAt' => '2026-01-06T10:00:00Z', 'author' => null],
                ['submittedAt' => '2026-01-07T10:00:00Z'],
                ['submittedAt' => '2026-01-08T10:00:00Z', 'author' => ['login' => 'pamil']],
            ]],
        ], 'Sylius');

        self::assertCount(1, $pullRequest['reviewers']);
    }

    public function testTheIssueMapperFlattensTheAuthorAndRepository(): void
    {
        $issue = (new IssueMapper())->fromNode([
            'number' => 7,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'pamil', 'avatarUrl' => 'a', 'url' => 'u'],
            'repository' => ['name' => 'Sylius'],
        ]);

        self::assertSame(7, $issue['number']);
        self::assertSame('pamil', $issue['login']);
        self::assertNull($issue['name']);
        self::assertSame('Sylius', $issue['repository']);
    }
}
