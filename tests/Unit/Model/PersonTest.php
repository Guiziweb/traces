<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Person;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Person::class)]
final class PersonTest extends TestCase
{
    public function testItReadsAGraphQLNode(): void
    {
        $person = Person::fromGraphQL([
            'login' => 'loic425',
            'name' => 'Loïc',
            'avatarUrl' => 'https://avatars.githubusercontent.com/u/1',
            'url' => 'https://github.com/loic425',
        ]);

        self::assertSame([
            'login' => 'loic425',
            'name' => 'Loïc',
            'avatar_url' => 'https://avatars.githubusercontent.com/u/1',
            'html_url' => 'https://github.com/loic425',
        ], $person->toArray());
    }

    public function testADeletedGithubAccountLeavesEveryFieldEmpty(): void
    {
        $person = Person::fromGraphQL(null);

        self::assertSame([
            'login' => null,
            'name' => null,
            'avatar_url' => null,
            'html_url' => null,
        ], $person->toArray());
    }

    public function testItIgnoresFieldsThatAreNotText(): void
    {
        $person = Person::fromGraphQL(['login' => 'loic425', 'name' => 42]);

        self::assertSame('loic425', $person->login);
        self::assertNull($person->name);
    }

    public function testItReadsAStoredProfile(): void
    {
        $person = Person::fromProfile([
            'login' => 'loic425',
            'name' => 'Loïc',
            'avatar_url' => 'https://avatars.githubusercontent.com/u/1',
            'html_url' => 'https://github.com/loic425',
            'contributions' => 500,
        ]);

        self::assertSame('loic425', $person->login);
        self::assertSame('Loïc', $person->name);
        self::assertSame('https://avatars.githubusercontent.com/u/1', $person->avatarUrl);
        self::assertSame('https://github.com/loic425', $person->htmlUrl);
    }
}
