<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Symfony\Component\Clock\ClockInterface;

final readonly class RankingBuilder
{
    public function __construct(
        private IdentityResolver $identityResolver,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<array-key, int>                                                    $counts
     * @param array<array-key, array<string, int>>                                     $countsByYear
     * @param array<string, mixed>                                                     $contributors
     * @param array<string, array{name: string, avatar_url: string, html_url: string}> $identities
     *
     * @return array{updatedAt: string, items: array<array{rank: int, login: string, name: string, avatar_url: string, html_url: string, count: int, countByYear: array<string, int>}>}
     */
    public function build(
        array $counts,
        array $countsByYear,
        array $contributors,
        array $identities,
        Configuration $configuration,
    ): array {
        $logins = array_map(strval(...), array_keys($counts));
        usort($logins, fn (string $a, string $b): int => ($counts[$b] <=> $counts[$a]) ?: strcmp($a, $b));

        $items = [];
        $rank = 1;

        foreach ($logins as $login) {
            if ($counts[$login] <= 0 || $configuration->isExcluded($login)) {
                continue;
            }

            $identity = $this->identityResolver->resolve($login, $contributors, $identities);

            $items[] = [
                'rank' => $rank,
                'login' => $login,
                'name' => $identity['name'],
                'avatar_url' => $identity['avatar_url'],
                'html_url' => $identity['html_url'],
                'count' => $counts[$login],
                'countByYear' => $countsByYear[$login] ?? [],
            ];
            ++$rank;
        }

        return [
            'updatedAt' => $this->clock->now()->format(\DATE_ATOM),
            'items' => $items,
        ];
    }
}
