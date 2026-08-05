<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Model;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Model\AdvisoryMapper;

#[CoversClass(AdvisoryMapper::class)]
final class AdvisoryMapperTest extends TestCase
{
    private AdvisoryMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new AdvisoryMapper();
    }

    public function testItMapsAnAdvisoryWithItsRepository(): void
    {
        $advisory = $this->mapper->fromNode([
            'ghsa_id' => 'GHSA-xxxx',
            'severity' => 'high',
            'published_at' => '2026-01-01T00:00:00Z',
            'credits_detailed' => [],
        ], 'Sylius');

        self::assertNotNull($advisory);
        self::assertSame('GHSA-xxxx', $advisory['ghsa_id']);
        self::assertSame('Sylius', $advisory['repository']);
        self::assertNull($advisory['cve_id']);
    }

    public function testAWithdrawnAdvisoryIsDropped(): void
    {
        $advisory = $this->mapper->fromNode([
            'ghsa_id' => 'GHSA-xxxx',
            'withdrawn_at' => '2026-02-01T00:00:00Z',
        ], 'Sylius');

        self::assertNull($advisory);
    }

    public function testItKeepsOnlyAcceptedCredits(): void
    {
        $advisory = $this->mapper->fromNode(['credits_detailed' => [
            ['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => 'finder']],
            ['state' => 'pending', 'type' => 'reporter', 'user' => ['login' => 'waiting']],
            ['type' => 'reporter', 'user' => ['login' => 'stateless']],
        ]], 'Sylius');

        self::assertNotNull($advisory);
        self::assertSame(['finder'], array_column($advisory['credits'], 'login'));
    }

    public function testItSkipsCreditsWithoutALogin(): void
    {
        $advisory = $this->mapper->fromNode(['credits_detailed' => [
            ['state' => 'accepted', 'type' => 'reporter', 'user' => []],
            ['state' => 'accepted', 'type' => 'reporter'],
            ['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => 'finder']],
        ]], 'Sylius');

        self::assertNotNull($advisory);
        self::assertCount(1, $advisory['credits']);
    }

    public function testItFlattensTheCreditedUser(): void
    {
        $advisory = $this->mapper->fromNode(['credits_detailed' => [[
            'state' => 'accepted',
            'type' => 'remediation_developer',
            'user' => ['login' => 'fixer', 'avatar_url' => 'https://avatar', 'html_url' => 'https://profile'],
        ]]], 'Sylius');

        self::assertNotNull($advisory);
        self::assertSame([
            'login' => 'fixer',
            'avatar_url' => 'https://avatar',
            'html_url' => 'https://profile',
            'type' => 'remediation_developer',
        ], $advisory['credits'][0]);
    }
}
