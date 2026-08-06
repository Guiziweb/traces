<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Aggregator;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Model\MergedPullRequest;

final readonly class NewContributorsAggregator
{
    /**
     * @param iterable<MergedPullRequest>                $pullRequests
     * @param array<string, array<string, mixed>|string> $contributors
     *
     * @return array<string, array<string, mixed>>
     */
    public function aggregate(iterable $pullRequests, array $contributors, Configuration $configuration, int $limit): array
    {
        $newcomers = [];

        foreach ($pullRequests as $pullRequest) {
            $login = $pullRequest->authorLogin;

            if ($configuration->isExcluded($login) || !isset($contributors[$login]) || !is_array($contributors[$login])) {
                continue;
            }

            if (!isset($newcomers[$login])) {
                $newcomers[$login] = [
                    'login' => $login,
                    'name' => $contributors[$login]['name'] ?? null,
                    'avatar_url' => $contributors[$login]['avatar_url'] ?? null,
                    'html_url' => $contributors[$login]['html_url'] ?? null,
                    'contributions' => $contributors[$login]['contributions'] ?? 0,
                    'firstContributionAt' => $pullRequest->mergedAt,
                ];

                continue;
            }

            if ($pullRequest->mergedAt < $newcomers[$login]['firstContributionAt']) {
                $newcomers[$login]['firstContributionAt'] = $pullRequest->mergedAt;
            }
        }

        uasort($newcomers, static fn (array $a, array $b): int => strcmp($b['firstContributionAt'], $a['firstContributionAt']));

        return array_slice($newcomers, 0, $limit, true);
    }
}
