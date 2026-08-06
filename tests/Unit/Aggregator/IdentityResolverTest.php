<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Aggregator;

use Guiziweb\Traces\Aggregator\IdentityResolver;
use Guiziweb\Traces\Model\Issue;
use Guiziweb\Traces\Model\Person;
use Guiziweb\Traces\Model\Review;
use Guiziweb\Traces\Model\ReviewedPullRequest;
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
            [new ReviewedPullRequest(1, new Person('gsadee', 'Grzegorz', 'a', 'h'), 'Sylius', null, [
                new Review(new Person('pamil', 'Paweł', 'p', 'ph'), null),
            ])],
            [new Issue(1, new Person('Zales0123', 'Mateusz', 'z', 'zh'), 'Sylius', null)],
        );

        self::assertSame(['gsadee', 'pamil', 'Zales0123'], array_keys($identities));
        self::assertSame(['name' => 'Paweł', 'avatar_url' => 'p', 'html_url' => 'ph'], $identities['pamil']);
    }

    public function testALoginIsKeptOnItsFirstAppearance(): void
    {
        $identities = $this->resolver->collect(
            [
                new ReviewedPullRequest(1, new Person('gsadee', 'First', 'a', 'h'), 'Sylius', null, []),
                new ReviewedPullRequest(2, new Person('gsadee', 'Second', 'b', 'i'), 'Sylius', null, []),
            ],
            [],
        );

        self::assertSame('First', $identities['gsadee']['name']);
    }

    public function testItSkipsEntriesWithoutAUsableLogin(): void
    {
        $identities = $this->resolver->collect(
            [
                new ReviewedPullRequest(1, new Person(null), 'Sylius', null, []),
                new ReviewedPullRequest(2, new Person(''), 'Sylius', null, []),
            ],
            [],
        );

        self::assertSame([], $identities);
    }

    public function testAMissingFieldFallsBackToTheLogin(): void
    {
        $identities = $this->resolver->collect(
            [new ReviewedPullRequest(1, new Person('ghost'), 'Sylius', null, [])],
            [],
        );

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
