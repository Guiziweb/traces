<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\AdvisoryCredit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AdvisoryCredit::class)]
final class AdvisoryCreditTest extends TestCase
{
    public function testItKeepsOnlyAcceptedCredits(): void
    {
        $credits = AdvisoryCredit::acceptedFromNodes([
            ['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => 'finder']],
            ['state' => 'pending', 'type' => 'reporter', 'user' => ['login' => 'waiting']],
            ['state' => 'declined', 'type' => 'reporter', 'user' => ['login' => 'refused']],
        ]);

        self::assertCount(1, $credits);
        self::assertSame('finder', $credits[0]->person->login);
        self::assertSame('reporter', $credits[0]->type);
    }

    public function testItSkipsCreditsWithoutAUsableUser(): void
    {
        $credits = AdvisoryCredit::acceptedFromNodes([
            ['state' => 'accepted', 'type' => 'reporter'],
            ['state' => 'accepted', 'type' => 'reporter', 'user' => 'oops'],
            ['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => '']],
            'not an object',
        ]);

        self::assertSame([], $credits);
    }

    public function testItIgnoresATypeThatIsNotText(): void
    {
        $credits = AdvisoryCredit::acceptedFromNodes([
            ['state' => 'accepted', 'type' => 42, 'user' => ['login' => 'finder']],
        ]);

        self::assertNull($credits[0]->type);
    }

    public function testItReadsStoredCredits(): void
    {
        $credits = AdvisoryCredit::fromStoredNodes([
            ['login' => 'finder', 'name' => 'The Finder', 'avatar_url' => 'a', 'html_url' => 'h', 'type' => 'reporter'],
            ['login' => null, 'type' => 'reporter'],
            'not an object',
        ]);

        self::assertCount(1, $credits);
        self::assertSame([
            'login' => 'finder',
            'name' => 'The Finder',
            'avatar_url' => 'a',
            'html_url' => 'h',
            'type' => 'reporter',
        ], $credits[0]->toArray());
    }

    public function testItIgnoresAStoredTypeThatIsNotText(): void
    {
        $credits = AdvisoryCredit::fromStoredNodes([['login' => 'finder', 'type' => 42]]);

        self::assertNull($credits[0]->type);
    }
}
