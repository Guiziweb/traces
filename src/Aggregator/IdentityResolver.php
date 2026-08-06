<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Model\Issue;
use Guiziweb\Traces\Model\Person;
use Guiziweb\Traces\Model\ReviewedPullRequest;

final readonly class IdentityResolver
{
    /**
     * @param iterable<ReviewedPullRequest> $pullRequests
     * @param iterable<Issue>               $issues
     *
     * @return array<string, array{name: string, avatar_url: string, html_url: string}>
     */
    public function collect(iterable $pullRequests, iterable $issues): array
    {
        $identities = [];

        foreach ($pullRequests as $pullRequest) {
            $this->add($identities, $pullRequest->author);

            foreach ($pullRequest->reviews as $review) {
                $this->add($identities, $review->reviewer);
            }
        }

        foreach ($issues as $issue) {
            $this->add($identities, $issue->author);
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
     */
    private function add(array &$identities, Person $person): void
    {
        $login = $person->login;

        if ($login === null || $login === '' || isset($identities[$login])) {
            return;
        }

        $identities[$login] = self::identity($login, $person->toArray());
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
