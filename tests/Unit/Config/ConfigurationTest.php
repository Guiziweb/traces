<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Config;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Config\Configuration;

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

    public function testARepositoryListedTwiceBelongsToTheLastCategory(): void
    {
        $configuration = new Configuration('Sylius', repositoryCategories: [
            'tools' => ['.github'],
            'others' => ['.github'],
        ]);

        self::assertSame('others', $configuration->categoryOf('.github'));
    }
}
