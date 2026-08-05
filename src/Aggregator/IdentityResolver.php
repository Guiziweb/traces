<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Aggregator;

final readonly class IdentityResolver
{
    /**
     * @param array<array{login?: string|null, name?: string|null, avatar_url?: string|null, html_url?: string|null, reviewers?: array<array{login: string, name?: string|null, avatar_url?: string|null, html_url?: string|null}>}> $pullRequests
     * @param array<array{login?: string|null, name?: string|null, avatar_url?: string|null, html_url?: string|null}> $issues
     *
     * @return array<string, array{name: string, avatar_url: string, html_url: string}>
     */
    public function collect(array $pullRequests, array $issues): array
    {
        $identities = [];

        foreach ($pullRequests as $pullRequest) {
            $this->add($identities, $pullRequest);

            foreach ($pullRequest['reviewers'] ?? [] as $reviewer) {
                $this->add($identities, $reviewer);
            }
        }

        foreach ($issues as $issue) {
            $this->add($identities, $issue);
        }

        return $identities;
    }

    /**
     * @param array<string, mixed>                                                   $contributors
     * @param array<string, array{name: string, avatar_url: string, html_url: string}> $identities
     *
     * @return array{name: string, avatar_url: string, html_url: string}
     */
    public function resolve(string $login, array $contributors, array $identities): array
    {
        if (isset($contributors[$login]) && is_array($contributors[$login])) {
            return self::identity($login, $contributors[$login]);
        }

        return $identities[$login] ?? self::identity($login, []);
    }

    /**
     * @param array<string, array{name: string, avatar_url: string, html_url: string}> $identities
     * @param array<string, mixed>                                                     $source
     */
    private function add(array &$identities, array $source): void
    {
        $login = $source['login'] ?? null;

        if (!is_string($login) || $login === '' || isset($identities[$login])) {
            return;
        }

        $identities[$login] = self::identity($login, $source);
    }

    /**
     * @param array<string, mixed> $source
     *
     * @return array{name: string, avatar_url: string, html_url: string}
     */
    private static function identity(string $login, array $source): array
    {
        return [
            'name' => (string) ($source['name'] ?? $login),
            'avatar_url' => (string) ($source['avatar_url'] ?? ''),
            'html_url' => (string) ($source['html_url'] ?? 'https://github.com/' . $login),
        ];
    }
}
