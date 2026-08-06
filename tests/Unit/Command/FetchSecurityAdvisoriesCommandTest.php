<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Api\RestClient;
use Guiziweb\Traces\Command\FetchSecurityAdvisoriesCommand;
use Guiziweb\Traces\Model\AdvisoryMapper;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(FetchSecurityAdvisoriesCommand::class)]
final class FetchSecurityAdvisoriesCommandTest extends CommandTestCase
{
    public function testItStampsEachAdvisoryWithItsRepository(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $tester = $this->execute($this->command([$this->advisory('GHSA-1')]));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Security advisories fetched', $tester->getDisplay());

        $advisories = $this->store->read(DataFile::SecurityAdvisories);
        self::assertSame('GHSA-1', $advisories[0]['ghsa_id']);
        self::assertSame('Sylius', $advisories[0]['repository']);
    }

    public function testItDropsWithdrawnAdvisories(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([
            $this->advisory('GHSA-1'),
            ['ghsa_id' => 'GHSA-2', 'withdrawn_at' => '2026-01-01T00:00:00Z', 'credits_detailed' => []],
        ]));

        self::assertSame(['GHSA-1'], array_column($this->store->read(DataFile::SecurityAdvisories), 'ghsa_id'));
    }

    public function testItKeepsOnlyTheAcceptedCredits(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([[
            'ghsa_id' => 'GHSA-1',
            'credits_detailed' => [
                ['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => 'gsadee']],
                ['state' => 'pending', 'type' => 'reporter', 'user' => ['login' => 'pamil']],
            ],
        ]]));

        $credits = $this->store->read(DataFile::SecurityAdvisories)[0]['credits'];
        self::assertSame(['gsadee'], array_column($credits, 'login'));
    }

    public function testARepositoryWithoutAdvisoriesIsSkipped(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([]));

        self::assertSame([], $this->store->read(DataFile::SecurityAdvisories));
    }

    public function testTheRepositoryOptionNarrowsTheScan(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin', 'Stack']);

        $tester = new CommandTester($this->command([$this->advisory('GHSA-1')]));
        $tester->execute(['--config' => $this->configFile, '--repository' => 'Sylius']);

        self::assertStringContainsString('1 repositories to scan', $tester->getDisplay());
    }

    /**
     * @return array<string, mixed>
     */
    private function advisory(string $id): array
    {
        return [
            'ghsa_id' => $id,
            'summary' => 'A flaw',
            'severity' => 'high',
            'credits_detailed' => [['state' => 'accepted', 'type' => 'reporter', 'user' => ['login' => 'gsadee']]],
        ];
    }

    /**
     * @param array<array<string, mixed>> $nodes
     */
    private function command(array $nodes): FetchSecurityAdvisoriesCommand
    {
        $rest = $this->createMock(RestClient::class);
        $rest->method('getRepoSecurityAdvisories')->willReturn($nodes);

        return new FetchSecurityAdvisoriesCommand($rest, new AdvisoryMapper(), $this->store, $this->loader());
    }
}
