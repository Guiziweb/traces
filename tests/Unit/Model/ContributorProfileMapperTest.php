<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\ContributorProfileMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContributorProfileMapper::class)]
final class ContributorProfileMapperTest extends TestCase
{
    private ContributorProfileMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ContributorProfileMapper();
    }

    public function testItDropsTheNestedPayloadGithubReturns(): void
    {
        $profile = $this->mapper->fromUser(
            ['login' => 'loic425', 'plan' => ['name' => 'free']],
            new Configuration('Sylius'),
        );

        self::assertSame(['login' => 'loic425'], $profile);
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
}
