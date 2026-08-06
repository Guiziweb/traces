<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Model;

use Guiziweb\Traces\Model\Advisory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Advisory::class)]
final class AdvisoryTest extends TestCase
{
    public function testItReadsARestNode(): void
    {
        $advisory = Advisory::fromNode([
            'ghsa_id' => 'GHSA-5597-7rmh-97q5',
            'cve_id' => 'CVE-2026-53637',
            'summary' => 'Cart FormComponent allows modification',
            'severity' => 'high',
            'published_at' => '2026-01-05T10:00:00Z',
            'html_url' => 'https://github.com/Sylius/Sylius/security/advisories/GHSA-5597-7rmh-97q5',
            'credits_detailed' => [
                ['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => 'finder']],
            ],
        ], 'Sylius');

        self::assertNotNull($advisory);
        self::assertSame('GHSA-5597-7rmh-97q5', $advisory->ghsaId);
        self::assertSame('CVE-2026-53637', $advisory->cveId);
        self::assertSame('high', $advisory->severity);
        self::assertSame('Sylius', $advisory->repository);
        self::assertCount(1, $advisory->credits);
    }

    public function testAWithdrawnAdvisoryIsDropped(): void
    {
        $advisory = Advisory::fromNode(['ghsa_id' => 'GHSA-1', 'withdrawn_at' => '2026-02-01T10:00:00Z'], 'Sylius');

        self::assertNull($advisory);
    }

    public function testItIgnoresFieldsThatAreNotText(): void
    {
        $advisory = Advisory::fromNode(['ghsa_id' => 42, 'credits_detailed' => 'nope'], 'Sylius');

        self::assertNotNull($advisory);
        self::assertNull($advisory->ghsaId);
        self::assertSame([], $advisory->credits);
    }

    public function testItRoundTripsThroughStorage(): void
    {
        $advisory = Advisory::fromNode([
            'ghsa_id' => 'GHSA-1',
            'cve_id' => 'CVE-1',
            'summary' => 'A summary',
            'severity' => 'low',
            'published_at' => '2026-01-05T10:00:00Z',
            'html_url' => 'https://github.com/advisory',
            'credits_detailed' => [
                ['state' => 'accepted', 'type' => 'reporter', 'user' => [
                    'login' => 'finder',
                    'avatar_url' => 'https://avatar',
                    'html_url' => 'https://profile',
                ]],
            ],
        ], 'Sylius');

        self::assertNotNull($advisory);
        self::assertSame($advisory->toArray(), Advisory::fromStored($advisory->toArray())->toArray());
    }

    public function testItReadsAnEmptyStoredEntryWithoutFailing(): void
    {
        $advisory = Advisory::fromStored([]);

        self::assertNull($advisory->ghsaId);
        self::assertSame('', $advisory->repository);
        self::assertSame([], $advisory->credits);
    }
}
