<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\Advisory;
use Guiziweb\Traces\Model\AdvisoryCredit;
use Symfony\Component\Clock\ClockInterface;

final readonly class SecurityRankingBuilder
{
    public const RESEARCH_TYPES = ['reporter', 'finder', 'analyst', 'coordinator'];

    public const REMEDIATION_TYPES = ['remediation_developer', 'remediation_reviewer', 'remediation_verifier'];

    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @param iterable<Advisory>   $advisories
     * @param array<string, mixed> $contributors
     *
     * @return array{updatedAt: string, items: array<array<string, mixed>>}
     */
    public function build(iterable $advisories, array $contributors, Configuration $configuration): array
    {
        $counts = [];
        $identities = [];

        foreach ($advisories as $advisory) {
            $publishedAt = $advisory->publishedAt;

            foreach ($this->familiesPerLogin($advisory->credits, $identities) as $login => $families) {
                $counts[$login] ??= [
                    'count' => 0,
                    'countByYear' => [],
                    'research' => 0,
                    'researchByYear' => [],
                    'remediation' => 0,
                    'remediationByYear' => [],
                ];

                YearlyCounter::bumpFromDate($counts[$login]['count'], $counts[$login]['countByYear'], $publishedAt);

                foreach (array_keys(array_filter($families)) as $family) {
                    YearlyCounter::bumpFromDate($counts[$login][$family], $counts[$login][$family . 'ByYear'], $publishedAt);
                }
            }
        }

        return [
            'updatedAt' => $this->clock->now()->format(\DATE_ATOM),
            'items' => $this->rank($counts, $identities, $contributors, $configuration),
        ];
    }

    /**
     * @param array<AdvisoryCredit>                                     $credits
     * @param array<string, array{avatar_url: string, html_url: string}> $identities
     *
     * @return array<string, array{research: bool, remediation: bool}>
     */
    private function familiesPerLogin(array $credits, array &$identities): array
    {
        $perLogin = [];

        foreach ($credits as $credit) {
            $isResearch = in_array($credit->type, self::RESEARCH_TYPES, true);
            $isRemediation = in_array($credit->type, self::REMEDIATION_TYPES, true);
            $login = $credit->person->login;

            if ($login === null || (!$isResearch && !$isRemediation)) {
                continue;
            }

            $perLogin[$login] = [
                'research' => ($perLogin[$login]['research'] ?? false) || $isResearch,
                'remediation' => ($perLogin[$login]['remediation'] ?? false) || $isRemediation,
            ];

            $identities[$login] ??= [
                'avatar_url' => $credit->person->avatarUrl ?? '',
                'html_url' => $credit->person->htmlUrl ?? 'https://github.com/' . $login,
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
        $logins = array_map(strval(...), array_keys($counts));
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
