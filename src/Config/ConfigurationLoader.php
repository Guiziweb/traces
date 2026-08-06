<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Config;

use RuntimeException;
use Symfony\Component\Yaml\Yaml;

final readonly class ConfigurationLoader
{
    public function load(string $file): Configuration
    {
        if (!is_readable($file)) {
            throw new RuntimeException(sprintf('File "%s" doesn\'t exist or is not readable', $file));
        }

        $config = Yaml::parse(file_get_contents($file) ?: '')['config'] ?? [];

        if (empty($config['organization'])) {
            throw new RuntimeException(sprintf('Key "config.organization" is missing from "%s".', $file));
        }

        return new Configuration(
            organization: $config['organization'],
            exclusions: $config['exclusions'] ?? [],
            keepExcludedUsers: $config['keepExcludedUsers'] ?? false,
            extractEmailDomain: $config['extractEmailDomain'] ?? false,
            fieldsWhitelist: array_flip($config['fieldsWhitelist'] ?? []),
            keptRepositories: $config['keepedRepositories'] ?? [],
            mirroredRepositories: $config['mirroredRepositories'] ?? [],
            repositoryCategories: $config['repositoryCategories'] ?? [],
        );
    }
}
