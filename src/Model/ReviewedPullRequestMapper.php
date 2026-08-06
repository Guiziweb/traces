<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class ReviewedPullRequestMapper
{
    /**
     * @param array<string, mixed> $node
     *
     * @return array{number: int, login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, repository: string, createdAt: string|null, reviewers: array<array<string, string|null>>}
     */
    public function fromNode(array $node, string $repository): array
    {
        $author = $node['author'] ?? null;

        return [
            'number' => $node['number'] ?? 0,
            'login' => $author['login'] ?? null,
            'name' => $author['name'] ?? null,
            'avatar_url' => $author['avatarUrl'] ?? null,
            'html_url' => $author['url'] ?? null,
            'repository' => $repository,
            'createdAt' => $node['createdAt'] ?? null,
            'reviewers' => $this->reviewers($node['reviews']['nodes'] ?? []),
        ];
    }

    /**
     * @param array<array<string, mixed>> $reviews
     *
     * @return array<array<string, string|null>>
     */
    private function reviewers(array $reviews): array
    {
        $reviewers = [];

        foreach ($reviews as $review) {
            $reviewer = $review['author'] ?? null;
            $login = $reviewer['login'] ?? null;

            if ($login === null || isset($reviewers[$login])) {
                continue;
            }

            $reviewers[$login] = [
                'login' => $login,
                'name' => $reviewer['name'] ?? null,
                'avatar_url' => $reviewer['avatarUrl'] ?? null,
                'html_url' => $reviewer['url'] ?? null,
                'submittedAt' => $review['submittedAt'] ?? null,
            ];
        }

        return array_values($reviewers);
    }
}
