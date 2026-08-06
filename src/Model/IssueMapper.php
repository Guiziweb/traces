<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class IssueMapper
{
    /**
     * @param array<string, mixed> $node
     *
     * @return array{number: int, login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, repository: string, createdAt: string|null}
     */
    public function fromNode(array $node): array
    {
        $author = $node['author'] ?? null;

        return [
            'number' => $node['number'] ?? 0,
            'login' => $author['login'] ?? null,
            'name' => $author['name'] ?? null,
            'avatar_url' => $author['avatarUrl'] ?? null,
            'html_url' => $author['url'] ?? null,
            'repository' => $node['repository']['name'] ?? '',
            'createdAt' => $node['createdAt'] ?? null,
        ];
    }
}
