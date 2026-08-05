<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Model;

final readonly class AdvisoryMapper
{
    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>|null
     */
    public function fromNode(array $node, string $repository): ?array
    {
        if (!empty($node['withdrawn_at'])) {
            return null;
        }

        return [
            'ghsa_id' => $node['ghsa_id'] ?? null,
            'cve_id' => $node['cve_id'] ?? null,
            'summary' => $node['summary'] ?? null,
            'severity' => $node['severity'] ?? null,
            'published_at' => $node['published_at'] ?? null,
            'html_url' => $node['html_url'] ?? null,
            'repository' => $repository,
            'credits' => $this->credits($node['credits_detailed'] ?? []),
        ];
    }

    /**
     * @param array<array<string, mixed>> $detailed
     *
     * @return array<array{login: string, avatar_url: string|null, html_url: string|null, type: string|null}>
     */
    private function credits(array $detailed): array
    {
        $credits = [];

        foreach ($detailed as $credit) {
            if (($credit['state'] ?? '') !== 'accepted') {
                continue;
            }

            $user = $credit['user'] ?? [];

            if (empty($user['login'])) {
                continue;
            }

            $credits[] = [
                'login' => $user['login'],
                'avatar_url' => $user['avatar_url'] ?? null,
                'html_url' => $user['html_url'] ?? null,
                'type' => $credit['type'] ?? null,
            ];
        }

        return $credits;
    }
}
