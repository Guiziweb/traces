<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class MergedPullRequestMapper
{
    /**
     * @param array<string, mixed> $node
     */
    public function fromStored(array $node): ?MergedPullRequest
    {
        if (($node['state'] ?? null) !== 'MERGED') {
            return null;
        }

        $authorLogin = $node['author']['login'] ?? '';
        $repository = $node['repository']['name'] ?? '';

        if ($authorLogin === '' || $repository === '') {
            return null;
        }

        $mergedAt = strtotime($node['mergedAt'] ?? '');

        if ($mergedAt === false) {
            return null;
        }

        return new MergedPullRequest($authorLogin, $repository, gmdate('Y', $mergedAt), gmdate('Y-m-d\TH:i:s\Z', $mergedAt));
    }
}
