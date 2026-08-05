<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Config;

final readonly class Configuration
{
    public const FALLBACK_CATEGORY = 'others';

    /**
     * @param array<string>             $exclusions
     * @param array<string, int>        $fieldsWhitelist
     * @param array<string>             $keptRepositories
     * @param array<string, array<int, string>> $repositoryCategories
     */
    public function __construct(
        public string $organization,
        public array $exclusions = [],
        public bool $keepExcludedUsers = false,
        public bool $extractEmailDomain = false,
        public array $fieldsWhitelist = [],
        public array $keptRepositories = [],
        public array $repositoryCategories = [],
    ) {
    }

    public function isExcluded(string $login): bool
    {
        return !$this->keepExcludedUsers && in_array($login, $this->exclusions, true);
    }

    public function categoryOf(string $repository): string
    {
        $category = self::FALLBACK_CATEGORY;

        foreach ($this->repositoryCategories as $candidate => $repositories) {
            if (in_array($repository, $repositories, true)) {
                $category = $candidate;
            }
        }

        return $category;
    }
}
