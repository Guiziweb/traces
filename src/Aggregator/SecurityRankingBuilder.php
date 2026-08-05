<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Aggregator;

use PrestaShop\Traces\Config\Configuration;
use Symfony\Component\Clock\ClockInterface;

final readonly class SecurityRankingBuilder
{
    public const RESEARCH_TYPES = ['reporter', 'finder', 'analyst', 'coordinator'];

    public const REMEDIATION_TYPES = ['remediation_developer', 'remediation_reviewer', 'remediation_verifier'];

    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @param array<array{published_at?: string|null, credits?: array<array{login: string, avatar_url?: string|null, html_url?: string|null, type?: string|null}>}> $advisories
     * @param array<string, mixed> $contributors
     *
     * @return array{updatedAt: string, items: array<array<string, mixed>>}
     */
    public function build(array $advisories, array $contributors, Configuration $configuration): array
    {
        $counts = [];
        $identities = [];

        foreach ($advisories as $advisory) {
            $publishedAt = $advisory['published_at'] ?? null;

            foreach ($this->familiesPerLogin($advisory['credits'] ?? [], $identities) as $login => $families) {
                $counts[$login] ??= [
                    'count' => 0,
                    'countByYear' => [],
                    'research' => 0,
                    'researchByYear' => [],
                    'remediation' => 0,
                    'remediationByYear' => [],
                ];

                YearlyCounter::bumpFromDate($counts[$login]['count'], $counts[$login]['countByYear'], $publishedAt);

                foreach (['research', 'remediation'] as $family) {
                    if ($families[$family]) {
                        YearlyCounter::bumpFromDate($counts[$login][$family], $counts[$login][$family . 'ByYear'], $publishedAt);
                    }
                }
            }
        }

        return [
            'updatedAt' => $this->clock->now()->format(\DATE_ATOM),
            'items' => $this->rank($counts, $identities, $contributors, $configuration),
        ];
    }

    /**
     * @param array<array{login: string, avatar_url?: string|null, html_url?: string|null, type?: string|null}> $credits
     * @param array<string, array{avatar_url: string, html_url: string}>                                        $identities
     *
     * @return array<string, array{research: bool, remediation: bool}>
     */
    private function familiesPerLogin(array $credits, array &$identities): array
    {
        $perLogin = [];

        foreach ($credits as $credit) {
            $type = $credit['type'] ?? '';
            $isResearch = in_array($type, self::RESEARCH_TYPES, true);
            $isRemediation = in_array($type, self::REMEDIATION_TYPES, true);

            if (!$isResearch && !$isRemediation) {
                continue;
            }

            $login = $credit['login'];
            $perLogin[$login]['research'] = ($perLogin[$login]['research'] ?? false) || $isResearch;
            $perLogin[$login]['remediation'] = ($perLogin[$login]['remediation'] ?? false) || $isRemediation;

            $identities[$login] ??= [
                'avatar_url' => $credit['avatar_url'] ?? '',
                'html_url' => $credit['html_url'] ?? 'https://github.com/' . $login,
            ];
        }

        return $perLogin;
    }

    /**
     * @param array<string, array<string, mixed>>                        $counts
     * @param array<string, array{avatar_url: string, html_url: string}> $identities
     * @param array<string, mixed>                                       $contributors
     *
     * @return array<array<string, mixed>>
     */
    private function rank(array $counts, array $identities, array $contributors, Configuration $configuration): array
    {
        $logins = array_keys($counts);
        usort($logins, fn (string $a, string $b): int => ($counts[$b]['count'] <=> $counts[$a]['count']) ?: strcmp($a, $b));

        $items = [];
        $rank = 1;

        foreach ($logins as $login) {
            if ($configuration->isExcluded($login)) {
                continue;
            }

            $contributor = isset($contributors[$login]) && is_array($contributors[$login]) ? $contributors[$login] : [];

            $items[] = [
                'rank' => $rank,
                'login' => $login,
                'name' => (string) ($contributor['name'] ?? $login),
                'avatar_url' => (string) ($contributor['avatar_url'] ?? $identities[$login]['avatar_url']),
                'html_url' => (string) ($contributor['html_url'] ?? $identities[$login]['html_url']),
            ] + $counts[$login];
            ++$rank;
        }

        return $items;
    }
}
