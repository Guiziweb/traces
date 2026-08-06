<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Aggregator\ContributorAggregator;
use Guiziweb\Traces\Command\GenerateContributorsCommand;
use Guiziweb\Traces\Model\MergedPullRequestMapper;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\MockClock;

#[CoversClass(GenerateContributorsCommand::class)]
final class GenerateContributorsCommandTest extends CommandTestCase
{
    public function testItCountsTheMergedPullRequestsOfEveryContributor(): void
    {
        $this->given(DataFile::Contributors, [
            'gsadee' => ['login' => 'gsadee', 'contributions' => 10],
            'updatedAt' => '2026-08-06T00:00:00+00:00',
        ]);
        $this->given(DataFile::PullRequests, ['pullRequests' => [
            $this->pullRequest('gsadee', 'Sylius'),
            $this->pullRequest('gsadee', 'RefundPlugin'),
        ]]);

        $tester = $this->execute($this->command());

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('2 pull requests read, 0 discarded', $tester->getDisplay());
        self::assertStringContainsString('1 contributors generated', $tester->getDisplay());

        $contributors = $this->store->read(DataFile::ContributorsPullRequests);
        self::assertSame(2, $contributors['gsadee']['mergedPullRequests']);
        self::assertSame(1, $contributors['gsadee']['categories']['core']['total']);
        self::assertSame(1, $contributors['gsadee']['categories']['plugins']['total']);
    }

    public function testItDiscardsUnmergedPullRequestsAndExcludedAuthors(): void
    {
        $this->given(DataFile::Contributors, ['gsadee' => ['login' => 'gsadee', 'contributions' => 1]]);
        $this->given(DataFile::PullRequests, ['pullRequests' => [
            $this->pullRequest('gsadee', 'Sylius'),
            $this->pullRequest('dependabot', 'Sylius'),
            ['state' => 'CLOSED', 'author' => ['login' => 'gsadee'], 'repository' => ['name' => 'Sylius']],
        ]]);

        $tester = $this->execute($this->command());

        self::assertStringContainsString('3 pull requests read, 2 discarded', $tester->getDisplay());
        self::assertSame(1, $this->store->read(DataFile::ContributorsPullRequests)['gsadee']['mergedPullRequests']);
    }

    public function testItStampsTheGenerationDate(): void
    {
        $this->given(DataFile::Contributors, ['gsadee' => ['login' => 'gsadee', 'contributions' => 1]]);
        $this->given(DataFile::PullRequests, ['pullRequests' => [$this->pullRequest('gsadee', 'Sylius')]]);

        $this->execute($this->command());

        self::assertArrayHasKey('updatedAt', $this->store->read(DataFile::ContributorsPullRequests));
    }

    /**
     * @return array<string, mixed>
     */
    private function pullRequest(string $login, string $repository): array
    {
        return [
            'state' => 'MERGED',
            'author' => ['login' => $login],
            'repository' => ['name' => $repository],
            'mergedAt' => '2026-01-15T10:00:00Z',
        ];
    }

    private function command(): GenerateContributorsCommand
    {
        return new GenerateContributorsCommand(
            new MergedPullRequestMapper(),
            new ContributorAggregator(new MockClock('2026-08-05 07:13:31')),
            $this->store,
            $this->loader(),
        );
    }
}
