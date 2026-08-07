<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Config;

use Guiziweb\Traces\Config\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Configuration::class)]
final class ConfigurationTest extends TestCase
{
    public function testItExcludesListedLogins(): void
    {
        $configuration = new Configuration('Sylius', exclusions: ['dependabot']);

        self::assertTrue($configuration->isExcluded('dependabot'));
        self::assertFalse($configuration->isExcluded('loic425'));
    }

    public function testItKeepsExcludedLoginsWhenAsked(): void
    {
        $configuration = new Configuration('Sylius', exclusions: ['dependabot'], keepExcludedUsers: true);

        self::assertFalse($configuration->isExcluded('dependabot'));
    }

    public function testItFlagsRepositoriesWhoseCommitsAreMirrored(): void
    {
        $configuration = new Configuration('Sylius', mirroredRepositories: ['Core', 'SyliusCoreBundle']);

        self::assertTrue($configuration->hasMirroredCommits('Core'));
        self::assertFalse($configuration->hasMirroredCommits('SyliusResourceBundle'));
    }

    public function testNoRepositoryIsMirroredByDefault(): void
    {
        self::assertFalse((new Configuration('Sylius'))->hasMirroredCommits('Core'));
    }

    public function testItFallsBackToOthersForUnknownRepositories(): void
    {
        $configuration = new Configuration('Sylius', repositoryCategories: ['core' => ['Sylius']]);

        self::assertSame('others', $configuration->categoryOf('SyliusResourceBundle'));
    }

    public function testItResolvesTheCategoryOfARepository(): void
    {
        $configuration = new Configuration('Sylius', repositoryCategories: [
            'core' => ['Sylius'],
            'tools' => ['.github'],
        ]);

        self::assertSame('core', $configuration->categoryOf('Sylius'));
        self::assertSame('tools', $configuration->categoryOf('.github'));
    }

    public function testARepositoryListedTwiceBelongsToTheFirstCategoryDeclared(): void
    {
        $configuration = new Configuration('Sylius', repositoryCategories: [
            'tools' => ['.github'],
            'others' => ['.github'],
        ]);

        self::assertSame('tools', $configuration->categoryOf('.github'));
    }
}
