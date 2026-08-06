<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Api\Connection;
use Guiziweb\Traces\Api\GraphQLPaginator;
use Guiziweb\Traces\Command\FetchRepositoriesCommand;
use Guiziweb\Traces\Storage\DataFile;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FetchRepositoriesCommand::class)]
final class FetchRepositoriesCommandTest extends CommandTestCase
{
    public function testItKeepsTheActiveRepositories(): void
    {
        $tester = $this->execute($this->command([
            ['nodes' => [
                ['name' => 'Sylius', 'isArchived' => false],
                ['name' => 'RefundPlugin', 'isArchived' => false],
            ]],
        ]));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('2 repositories fetched', $tester->getDisplay());
        self::assertSame(['Sylius', 'RefundPlugin'], $this->store->read(DataFile::Repositories));
    }

    public function testItDropsTheArchivedOnes(): void
    {
        $this->execute($this->command([
            ['nodes' => [
                ['name' => 'Sylius', 'isArchived' => false],
                ['name' => 'OldBundle', 'isArchived' => true],
            ]],
        ]));

        self::assertSame(['Sylius'], $this->store->read(DataFile::Repositories));
    }

    public function testItFollowsEveryPage(): void
    {
        $this->execute($this->command([
            ['nodes' => [['name' => 'Sylius', 'isArchived' => false]]],
            ['nodes' => [['name' => 'RefundPlugin', 'isArchived' => false]]],
        ]));

        self::assertCount(2, $this->store->read(DataFile::Repositories));
    }

    public function testItWarnsAboutTheUncategorisedRepositories(): void
    {
        $tester = $this->execute($this->command([
            ['nodes' => [
                ['name' => 'Sylius', 'isArchived' => false],
                ['name' => 'Newcomer', 'isArchived' => false],
            ]],
        ]));

        self::assertStringContainsString('Not categorised', $tester->getDisplay());
        self::assertStringContainsString('Newcomer', $tester->getDisplay());
    }

    public function testItStaysQuietWhenEverythingIsCategorised(): void
    {
        $tester = $this->execute($this->command([
            ['nodes' => [['name' => 'Sylius', 'isArchived' => false]]],
        ]));

        self::assertStringNotContainsString('Not categorised', $tester->getDisplay());
    }

    /**
     * @param array<array{nodes: array<array{name: string, isArchived: bool}>}> $pages
     */
    private function command(array $pages): FetchRepositoriesCommand
    {
        $paginator = $this->createMock(GraphQLPaginator::class);
        $paginator->method('paginate')->willReturnCallback(
            static fn (string $query, array $variables, Connection $connection): \Generator => yield from $pages,
        );

        return new FetchRepositoriesCommand($paginator, $this->store, $this->loader());
    }
}
