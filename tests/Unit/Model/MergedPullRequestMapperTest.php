<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\MergedPullRequest;
use Guiziweb\Traces\Model\MergedPullRequestMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MergedPullRequestMapper::class)]
#[CoversClass(MergedPullRequest::class)]
final class MergedPullRequestMapperTest extends TestCase
{
    private MergedPullRequestMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new MergedPullRequestMapper();
    }

    public function testItMapsAMergedPullRequest(): void
    {
        $pullRequest = $this->mapper->fromStored(self::node());

        self::assertNotNull($pullRequest);
        self::assertSame('loic425', $pullRequest->authorLogin);
        self::assertSame('SyliusResourceBundle', $pullRequest->repository);
        self::assertSame('2026', $pullRequest->year);
    }

    public function testItNormalisesTheMergeDateToUtc(): void
    {
        $pullRequest = $this->mapper->fromStored(self::node(['mergedAt' => '2026-01-01T23:00:00+02:00']));

        self::assertNotNull($pullRequest);
        self::assertSame('2026-01-01T21:00:00Z', $pullRequest->mergedAt);
    }

    /**
     * @param array<string, mixed> $node
     */
    #[DataProvider('uncountableNodes')]
    public function testItRejectsUncountableNodes(array $node): void
    {
        self::assertNull($this->mapper->fromStored($node));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function uncountableNodes(): iterable
    {
        yield 'not merged' => [self::node(['state' => 'CLOSED'])];
        yield 'no state' => [self::node(['state' => null])];
        yield 'no author' => [self::node(['author' => null])];
        yield 'empty author login' => [self::node(['author' => ['login' => '']])];
        yield 'no repository' => [self::node(['repository' => null])];
        yield 'unparsable merge date' => [self::node(['mergedAt' => 'not a date'])];
        yield 'missing merge date' => [self::node(['mergedAt' => null])];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function node(array $overrides = []): array
    {
        return $overrides + [
            'state' => 'MERGED',
            'author' => ['login' => 'loic425'],
            'repository' => ['name' => 'SyliusResourceBundle'],
            'mergedAt' => '2026-03-14T10:00:00Z',
        ];
    }
}
