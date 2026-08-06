<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Contributor;
use Guiziweb\Traces\Model\Newcomer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Newcomer::class)]
final class NewcomerTest extends TestCase
{
    public function testItTakesItsIdentityAndCommitCountFromTheContributor(): void
    {
        $contributor = new Contributor([
            'login' => 'loic425',
            'name' => 'Loïc',
            'avatar_url' => 'https://avatars.githubusercontent.com/u/1',
            'html_url' => 'https://github.com/loic425',
        ]);
        $contributor->addCommits('Sylius', 'core', 500);

        $newcomer = Newcomer::fromContributor($contributor, '2026-01-15T10:00:00Z');

        self::assertSame([
            'login' => 'loic425',
            'name' => 'Loïc',
            'avatar_url' => 'https://avatars.githubusercontent.com/u/1',
            'html_url' => 'https://github.com/loic425',
            'contributions' => 500,
            'firstContributionAt' => '2026-01-15T10:00:00Z',
        ], $newcomer->toArray());
    }
}
