<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Config;

use RuntimeException;
use Symfony\Component\Yaml\Yaml;

final readonly class ConfigurationLoader
{
    public function load(string $file): Configuration
    {
        $contents = is_readable($file) ? file_get_contents($file) : false;

        if ($contents === false) {
            throw new RuntimeException(sprintf('File "%s" doesn\'t exist or is not readable', $file));
        }

        $config = Yaml::parse($contents)['config'] ?? [];

        if (!is_array($config) || !is_string($config['organization'] ?? null) || $config['organization'] === '') {
            throw new RuntimeException(sprintf('Key "config.organization" is missing from "%s".', $file));
        }

        return new Configuration(
            organization: $config['organization'],
            exclusions: $config['exclusions'] ?? [],
            keepExcludedUsers: $config['keepExcludedUsers'] ?? false,
            fieldsWhitelist: array_flip($config['fieldsWhitelist'] ?? []),
            keptRepositories: $config['keptRepositories'] ?? [],
            mirroredRepositories: $config['mirroredRepositories'] ?? [],
            repositoryCategories: $config['repositoryCategories'] ?? [],
        );
    }
}
