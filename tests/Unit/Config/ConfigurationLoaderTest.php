<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Config;

use Guiziweb\Traces\Config\ConfigurationLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(ConfigurationLoader::class)]
final class ConfigurationLoaderTest extends TestCase
{
    private string $directory;

    private ConfigurationLoader $loader;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/traces-config-' . uniqid();
        mkdir($this->directory);
        $this->loader = new ConfigurationLoader();
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*') ?: []);
        rmdir($this->directory);
    }

    public function testItReadsEveryOption(): void
    {
        $configuration = $this->load(<<<'YAML'
            config:
                organization: 'Sylius'
                exclusions: ['dependabot']
                keepExcludedUsers: true
                extractEmailDomain: true
                fieldsWhitelist: ['login', 'id']
                keepedRepositories: ['old-bundle']
                repositoryCategories:
                    core: ['Sylius']
            YAML);

        self::assertSame('Sylius', $configuration->organization);
        self::assertSame(['dependabot'], $configuration->exclusions);
        self::assertTrue($configuration->keepExcludedUsers);
        self::assertTrue($configuration->extractEmailDomain);
        self::assertSame(['old-bundle'], $configuration->keptRepositories);
        self::assertSame(['core' => ['Sylius']], $configuration->repositoryCategories);
    }

    public function testItFlipsTheWhitelistForIntersection(): void
    {
        $configuration = $this->load("config:\n    organization: 'Sylius'\n    fieldsWhitelist: ['login', 'id']");

        self::assertSame(['login' => 0, 'id' => 1], $configuration->fieldsWhitelist);
    }

    public function testEveryOptionButTheOrganizationHasADefault(): void
    {
        $configuration = $this->load("config:\n    organization: 'Sylius'");

        self::assertSame([], $configuration->exclusions);
        self::assertFalse($configuration->keepExcludedUsers);
        self::assertFalse($configuration->extractEmailDomain);
        self::assertSame([], $configuration->fieldsWhitelist);
        self::assertSame([], $configuration->keptRepositories);
        self::assertSame([], $configuration->repositoryCategories);
    }

    public function testItRefusesAConfigurationWithoutAnOrganization(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Key "config.organization" is missing/');

        $this->load("config:\n    exclusions: ['dependabot']");
    }

    public function testItRefusesAnEmptyOrganization(): void
    {
        $this->expectException(RuntimeException::class);

        $this->load("config:\n    organization: ''");
    }

    public function testItReportsAnUnreadableFile(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches("/doesn't exist or is not readable/");

        $this->loader->load($this->directory . '/nope.yml');
    }

    private function load(string $yaml): \Guiziweb\Traces\Config\Configuration
    {
        $path = $this->directory . '/config.yml';
        file_put_contents($path, $yaml);

        return $this->loader->load($path);
    }
}
