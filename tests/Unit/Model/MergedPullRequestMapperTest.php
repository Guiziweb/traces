<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Model;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Model\MergedPullRequest;
use PrestaShop\Traces\Model\MergedPullRequestMapper;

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
