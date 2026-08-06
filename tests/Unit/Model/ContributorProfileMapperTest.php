<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorProfileMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContributorProfileMapper::class)]
final class ContributorProfileMapperTest extends TestCase
{
    private ContributorProfileMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ContributorProfileMapper();
    }

    public function testItStartsCountersAtZero(): void
    {
        $profile = $this->mapper->fromUser(['login' => 'loic425'], new Configuration('Sylius'));

        self::assertSame(0, $profile['contributions']);
        self::assertSame([], $profile['repositories']);
    }

    public function testItKeepsOnlyWhitelistedFields(): void
    {
        $profile = $this->mapper->fromUser(
            ['login' => 'loic425', 'id' => 1, 'secret' => 'nope'],
            new Configuration('Sylius', fieldsWhitelist: array_flip(['login', 'id'])),
        );

        self::assertArrayNotHasKey('secret', $profile);
        self::assertSame(1, $profile['id']);
    }

    public function testItKeepsEveryFieldWhenNoWhitelistIsConfigured(): void
    {
        $profile = $this->mapper->fromUser(['login' => 'loic425', 'bio' => 'hello'], new Configuration('Sylius'));

        self::assertSame('hello', $profile['bio']);
    }

    public function testItExtractsTheEmailDomainOnlyWhenAsked(): void
    {
        $user = ['login' => 'loic425', 'email' => 'someone@sylius.com'];

        self::assertArrayNotHasKey('email_domain', $this->mapper->fromUser($user, new Configuration('Sylius')));
        self::assertSame(
            'sylius.com',
            $this->mapper->fromUser($user, new Configuration('Sylius', extractEmailDomain: true))['email_domain'],
        );
    }

    public function testAnAbsentEmailYieldsAnEmptyDomain(): void
    {
        $profile = $this->mapper->fromUser(
            ['login' => 'loic425', 'email' => null],
            new Configuration('Sylius', extractEmailDomain: true),
        );

        self::assertSame('', $profile['email_domain']);
    }

    public function testAnAddressWithoutAnArobaseYieldsNoDomain(): void
    {
        $profile = $this->mapper->fromUser(
            ['login' => 'loic425', 'email' => 'not-an-address'],
            new Configuration('Sylius', extractEmailDomain: true),
        );

        self::assertSame('', $profile['email_domain']);
    }

    public function testItFlagsExcludedUsersOnlyWhenTheyAreKept(): void
    {
        $user = ['login' => 'dependabot'];

        self::assertArrayNotHasKey('excluded', $this->mapper->fromUser($user, new Configuration('Sylius', exclusions: ['dependabot'])));

        $profile = $this->mapper->fromUser(
            $user,
            new Configuration('Sylius', exclusions: ['dependabot'], keepExcludedUsers: true),
        );

        self::assertTrue($profile['excluded']);
    }

    #[DataProvider('blogs')]
    public function testItMakesTheBlogUrlAbsolute(mixed $blog, string $expected): void
    {
        $profile = $this->mapper->fromUser(['login' => 'loic425', 'blog' => $blog], new Configuration('Sylius'));

        self::assertSame($expected, $profile['blog']);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function blogs(): iterable
    {
        yield 'already https' => ['https://sylius.com', 'https://sylius.com'];
        yield 'already http' => ['http://sylius.com', 'http://sylius.com'];
        yield 'scheme added' => ['sylius.com', 'https://sylius.com'];
        yield 'empty' => ['', ''];
        yield 'null' => [null, ''];
    }
}
