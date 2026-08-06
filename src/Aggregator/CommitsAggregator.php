<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Symfony\Component\Clock\ClockInterface;

final readonly class CommitsAggregator
{
    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @param array<string, mixed> $profile
     *
     * @return array<string, mixed>
     */
    public function initialise(array $profile, Configuration $configuration): array
    {
        $categories = [];

        foreach ($configuration->repositoryCategories as $section => $repositories) {
            $categories[$section] = ['total' => 0, 'repositories' => []];

            foreach ($repositories as $repository) {
                $categories[$section]['repositories'][$repository] = 0;
            }
        }

        $categories[Configuration::FALLBACK_CATEGORY] ??= ['total' => 0, 'repositories' => []];
        $profile['categories'] = $categories;

        return $profile;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function add(array $user, string $repository, string $section, int $commits): array
    {
        $user['contributions'] += $commits;
        $user['repositories'][$repository] = $commits;
        $user['categories'][$section]['total'] += $commits;
        $user['categories'][$section]['repositories'][$repository] ??= 0;
        $user['categories'][$section]['repositories'][$repository] += $commits;

        return $user;
    }

    /**
     * @param array<string, array<string, mixed>> $users
     *
     * @return array<string, array<string, mixed>|string>
     */
    public function finalise(array $users): array
    {
        foreach ($users as $login => $user) {
            foreach ($user['categories'] as $section => $category) {
                $users[$login]['categories'][$section]['repositories'] = array_filter(
                    $category['repositories'],
                    static fn (int $commits): bool => $commits !== 0,
                );
            }
        }

        uasort($users, static fn (array $a, array $b): int => $b['contributions'] <=> $a['contributions']);

        $users['updatedAt'] = $this->clock->now()->format('Y-m-d H:i:s');

        return $users;
    }
}
