<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Aggregator\SecurityRankingBuilder;
use Guiziweb\Traces\Command\GenerateTopSecurityCommand;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\MockClock;

#[CoversClass(GenerateTopSecurityCommand::class)]
final class GenerateTopSecurityCommandTest extends CommandTestCase
{
    public function testItRanksTheCreditedSecurityContributors(): void
    {
        $this->given(DataFile::SecurityAdvisories, [[
            'ghsa_id' => 'GHSA-1',
            'repository' => 'Sylius',
            'credits' => [
                ['login' => 'gsadee', 'type' => 'reporter', 'avatar_url' => 'a', 'html_url' => 'h'],
                ['login' => 'pamil', 'type' => 'remediation_developer', 'avatar_url' => 'a', 'html_url' => 'h'],
            ],
        ]]);

        $tester = $this->execute($this->command());

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Top security generated', $tester->getDisplay());

        $ranking = $this->store->read(DataFile::TopSecurity);
        self::assertCount(2, $ranking['items']);
        self::assertSame(['gsadee', 'pamil'], array_column($ranking['items'], 'login'));
    }

    public function testItRunsWithoutAnyAdvisory(): void
    {
        $this->given(DataFile::SecurityAdvisories, []);

        $tester = $this->execute($this->command());

        self::assertSame(0, $tester->getStatusCode());
        self::assertSame([], $this->store->read(DataFile::TopSecurity)['items']);
    }

    public function testItLeavesOutTheExcludedLogins(): void
    {
        $this->given(DataFile::SecurityAdvisories, [[
            'ghsa_id' => 'GHSA-1',
            'repository' => 'Sylius',
            'credits' => [['login' => 'dependabot', 'type' => 'reporter', 'avatar_url' => 'a', 'html_url' => 'h']],
        ]]);

        $this->execute($this->command());

        self::assertSame([], $this->store->read(DataFile::TopSecurity)['items']);
    }

    public function testItNamesTheContributorsItAlreadyKnows(): void
    {
        $this->given(DataFile::ContributorsPullRequests, [
            'gsadee' => ['login' => 'gsadee', 'name' => 'Grzegorz', 'avatar_url' => 'a', 'html_url' => 'h'],
        ]);
        $this->given(DataFile::SecurityAdvisories, [[
            'ghsa_id' => 'GHSA-1',
            'repository' => 'Sylius',
            'credits' => [['login' => 'gsadee', 'type' => 'reporter', 'avatar_url' => '', 'html_url' => '']],
        ]]);

        $this->execute($this->command());

        self::assertSame('Grzegorz', $this->store->read(DataFile::TopSecurity)['items'][0]['name']);
    }

    private function command(): GenerateTopSecurityCommand
    {
        return new GenerateTopSecurityCommand(
            new SecurityRankingBuilder(new MockClock()),
            $this->store,
            $this->loader(),
        );
    }
}
