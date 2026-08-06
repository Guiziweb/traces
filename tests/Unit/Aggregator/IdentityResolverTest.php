<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\IdentityResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityResolver::class)]
final class IdentityResolverTest extends TestCase
{
    private IdentityResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new IdentityResolver();
    }

    public function testItCollectsAuthorsReviewersAndIssueReporters(): void
    {
        $identities = $this->resolver->collect(
            [[
                'login' => 'gsadee',
                'name' => 'Grzegorz',
                'avatar_url' => 'a',
                'html_url' => 'h',
                'reviewers' => [['login' => 'pamil', 'name' => 'Paweł', 'avatar_url' => 'p', 'html_url' => 'ph']],
            ]],
            [['login' => 'Zales0123', 'name' => 'Mateusz', 'avatar_url' => 'z', 'html_url' => 'zh']],
        );

        self::assertSame(['gsadee', 'pamil', 'Zales0123'], array_keys($identities));
        self::assertSame(['name' => 'Paweł', 'avatar_url' => 'p', 'html_url' => 'ph'], $identities['pamil']);
    }

    public function testALoginIsKeptOnItsFirstAppearance(): void
    {
        $identities = $this->resolver->collect(
            [
                ['login' => 'gsadee', 'name' => 'First', 'avatar_url' => 'a', 'html_url' => 'h'],
                ['login' => 'gsadee', 'name' => 'Second', 'avatar_url' => 'b', 'html_url' => 'i'],
            ],
            [],
        );

        self::assertSame('First', $identities['gsadee']['name']);
    }

    public function testItSkipsEntriesWithoutAUsableLogin(): void
    {
        $identities = $this->resolver->collect(
            [['login' => null], ['login' => ''], ['name' => 'no login at all']],
            [],
        );

        self::assertSame([], $identities);
    }

    public function testAMissingFieldFallsBackToTheLogin(): void
    {
        $identities = $this->resolver->collect([['login' => 'ghost']], []);

        self::assertSame([
            'name' => 'ghost',
            'avatar_url' => '',
            'html_url' => 'https://github.com/ghost',
        ], $identities['ghost']);
    }

    public function testTheFetchedContributorsWinOverTheCollectedIdentities(): void
    {
        $identity = $this->resolver->resolve(
            'gsadee',
            ['gsadee' => ['name' => 'From contributors', 'avatar_url' => 'a', 'html_url' => 'h']],
            ['gsadee' => ['name' => 'From pull requests', 'avatar_url' => 'b', 'html_url' => 'i']],
        );

        self::assertSame('From contributors', $identity['name']);
    }

    public function testItFallsBackToTheCollectedIdentity(): void
    {
        $identity = $this->resolver->resolve(
            'pamil',
            [],
            ['pamil' => ['name' => 'From pull requests', 'avatar_url' => 'b', 'html_url' => 'i']],
        );

        self::assertSame('From pull requests', $identity['name']);
    }

    public function testAnUnknownLoginStillGetsAnIdentity(): void
    {
        $identity = $this->resolver->resolve('stranger', [], []);

        self::assertSame([
            'name' => 'stranger',
            'avatar_url' => '',
            'html_url' => 'https://github.com/stranger',
        ], $identity);
    }

    public function testAContributorStoredAsSomethingElseIsIgnored(): void
    {
        $identity = $this->resolver->resolve('updatedAt', ['updatedAt' => '2026-08-06T00:00:00+00:00'], []);

        self::assertSame('updatedAt', $identity['name']);
    }
}
