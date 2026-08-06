<?php

declare(strict_types=1);

namespace Guiziweb\Traces;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Console\DependencyInjection\AddConsoleCommandPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final readonly class ContainerFactory
{
    public static function create(string $projectDir, ?string $ghtoken): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('traces.cache_dir', $projectDir . '/var');
        $container->setParameter('traces.output_dir', $projectDir . '/output');
        $container->setParameter('traces.github_token', $ghtoken);

        $loader = new YamlFileLoader($container, new FileLocator($projectDir . '/config'));
        $loader->load('services.yaml');

        $container->addCompilerPass(new AddConsoleCommandPass());
        $container->compile();

        return $container;
    }
}
