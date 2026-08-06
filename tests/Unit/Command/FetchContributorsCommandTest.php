<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Aggregator\CommitsAggregator;
use Guiziweb\Traces\Api\RestClient;
use Guiziweb\Traces\Command\FetchContributorsCommand;
use Guiziweb\Traces\Model\ContributorProfileMapper;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\MockClock;

#[CoversClass(FetchContributorsCommand::class)]
final class FetchContributorsCommandTest extends CommandTestCase
{
    public function testItSumsTheCommitsOfEveryRepository(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin']);

        $tester = $this->execute($this->command([
            'Sylius' => [['login' => 'gsadee', 'contributions' => 10]],
            'RefundPlugin' => [['login' => 'gsadee', 'contributions' => 5]],
        ]));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('1 contributors fetched', $tester->getDisplay());

        $contributors = $this->store->read(DataFile::Contributors);
        self::assertSame(15, $contributors['gsadee']['contributions']);
        self::assertSame(['Sylius' => 10, 'RefundPlugin' => 5], $contributors['gsadee']['repositories']);
    }

    public function testItFilesTheCommitsUnderTheRepositoryCategory(): void
    {
        $this->given(DataFile::Repositories, ['Sylius', 'RefundPlugin']);

        $this->execute($this->command([
            'Sylius' => [['login' => 'gsadee', 'contributions' => 10]],
            'RefundPlugin' => [['login' => 'gsadee', 'contributions' => 5]],
        ]));

        $categories = $this->store->read(DataFile::Contributors)['gsadee']['categories'];
        self::assertSame(10, $categories['core']['total']);
        self::assertSame(5, $categories['plugins']['total']);
    }

    public function testItLeavesOutTheExcludedLogins(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $this->execute($this->command([
            'Sylius' => [
                ['login' => 'gsadee', 'contributions' => 10],
                ['login' => 'dependabot', 'contributions' => 99],
            ],
        ]));

        self::assertArrayNotHasKey('dependabot', $this->store->read(DataFile::Contributors));
    }

    public function testAMirrorKeepsItsContributorsButNotItsCommits(): void
    {
        file_put_contents($this->configFile, <<<'YAML'
            config:
                organization: 'Sylius'
                mirroredRepositories: ['SyliusAddressingBundle']
                repositoryCategories:
                    core: ['Sylius', 'SyliusAddressingBundle']
            YAML);

        $this->given(DataFile::Repositories, ['SyliusAddressingBundle']);

        $this->execute($this->command([
            'SyliusAddressingBundle' => [['login' => 'gsadee', 'contributions' => 937]],
        ]));

        $contributors = $this->store->read(DataFile::Contributors);
        self::assertArrayHasKey('gsadee', $contributors);
        self::assertSame(0, $contributors['gsadee']['contributions']);
    }

    public function testADeletedProfileFallsBackToWhatTheRepositoryKnows(): void
    {
        $this->given(DataFile::Repositories, ['Sylius']);

        $rest = $this->createMock(RestClient::class);
        $rest->method('getContributors')->willReturn([['login' => 'ghost', 'contributions' => 3, 'avatar_url' => 'a']]);
        $rest->method('getUser')->willReturn([]);

        $this->execute(new FetchContributorsCommand(
            $rest,
            new CommitsAggregator(new MockClock()),
            new ContributorProfileMapper(),
            $this->store,
            $this->loader(),
        ));

        self::assertArrayHasKey('ghost', $this->store->read(DataFile::Contributors));
    }

    /**
     * @param array<string, array<array<string, mixed>>> $byRepository
     */
    private function command(array $byRepository): FetchContributorsCommand
    {
        $rest = $this->createMock(RestClient::class);
        $rest->method('getContributors')->willReturnCallback(
            static fn (string $organization, string $repository): array => $byRepository[$repository] ?? [],
        );
        $rest->method('getUser')->willReturnCallback(
            static fn (string $login): array => ['login' => $login, 'name' => $login, 'avatar_url' => 'a', 'html_url' => 'h'],
        );

        return new FetchContributorsCommand(
            $rest,
            new CommitsAggregator(new MockClock()),
            new ContributorProfileMapper(),
            $this->store,
            $this->loader(),
        );
    }
}
