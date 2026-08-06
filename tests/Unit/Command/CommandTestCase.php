<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Command;

use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

abstract class CommandTestCase extends TestCase
{
    protected string $directory;

    protected string $configFile;

    protected JsonStore $store;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/traces-' . uniqid();
        mkdir($this->directory);

        $this->configFile = $this->directory . '/config.yml';
        file_put_contents($this->configFile, <<<'YAML'
            config:
                organization: 'Sylius'
                exclusions: ['dependabot']
                repositoryCategories:
                    core: ['Sylius']
                    plugins: ['RefundPlugin']
            YAML);

        $this->store = new JsonStore($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*') ?: []);
        rmdir($this->directory);
    }

    protected function loader(): ConfigurationLoader
    {
        return new ConfigurationLoader();
    }

    /**
     * @param array<mixed> $data
     */
    protected function given(DataFile $file, array $data): void
    {
        $this->store->write($file, $data);
    }

    protected function execute(Command $command): CommandTester
    {
        $tester = new CommandTester($command);
        $tester->execute(['--config' => $this->configFile]);

        return $tester;
    }
}
