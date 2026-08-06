<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Issue;
use Guiziweb\Traces\Model\Person;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Issue::class)]
#[CoversClass(Person::class)]
final class IssueTest extends TestCase
{
    public function testItReadsAGraphqlNode(): void
    {
        $issue = Issue::fromGraphQL([
            'number' => 7,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'pamil', 'name' => 'Paweł', 'avatarUrl' => 'a', 'url' => 'h'],
            'repository' => ['name' => 'Sylius'],
        ]);

        self::assertSame(7, $issue->number);
        self::assertSame('pamil', $issue->author->login);
        self::assertSame('Sylius', $issue->repository);
        self::assertSame('2026-01-05T10:00:00Z', $issue->createdAt);
    }

    public function testADeletedAuthorLeavesEveryFieldNull(): void
    {
        $issue = Issue::fromGraphQL(['number' => 7, 'author' => null, 'repository' => ['name' => 'Sylius']]);

        self::assertNull($issue->author->login);
        self::assertNull($issue->author->name);
    }

    public function testAMalformedNodeFallsBackToSaneValues(): void
    {
        $issue = Issue::fromGraphQL([
            'number' => 'not an int',
            'createdAt' => 42,
            'author' => 'not an array',
            'repository' => 'not an array',
        ]);

        self::assertSame(0, $issue->number);
        self::assertSame('', $issue->repository);
        self::assertNull($issue->createdAt);
    }

    public function testARepositoryWithoutANameYieldsAnEmptyString(): void
    {
        self::assertSame('', Issue::fromGraphQL(['repository' => []])->repository);
    }

    public function testItKeepsTheStoredShape(): void
    {
        $stored = Issue::fromGraphQL([
            'number' => 7,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'pamil', 'name' => 'Paweł', 'avatarUrl' => 'a', 'url' => 'h'],
            'repository' => ['name' => 'Sylius'],
        ])->toArray();

        self::assertSame([
            'login' => 'pamil',
            'name' => 'Paweł',
            'avatar_url' => 'a',
            'html_url' => 'h',
            'number' => 7,
            'repository' => 'Sylius',
            'createdAt' => '2026-01-05T10:00:00Z',
        ], $stored);
    }

    public function testItReadsBackWhatItStored(): void
    {
        $stored = Issue::fromGraphQL([
            'number' => 7,
            'createdAt' => '2026-01-05T10:00:00Z',
            'author' => ['login' => 'pamil', 'name' => 'Paweł', 'avatarUrl' => 'a', 'url' => 'h'],
            'repository' => ['name' => 'Sylius'],
        ])->toArray();

        self::assertSame($stored, Issue::fromStored($stored)->toArray());
    }

    public function testAStoredEntryWithUnusableFieldsFallsBackToEmptyValues(): void
    {
        $issue = Issue::fromStored(['number' => 'seven', 'repository' => 42, 'createdAt' => 42]);

        self::assertSame(0, $issue->number);
        self::assertSame('', $issue->repository);
        self::assertNull($issue->createdAt);
        self::assertNull($issue->author->login);
    }
}
