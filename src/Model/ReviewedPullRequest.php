<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class ReviewedPullRequest
{
    /**
     * @param array<Review> $reviews
     */
    public function __construct(
        public int $number,
        public Person $author,
        public string $repository,
        public ?string $createdAt,
        public array $reviews,
    ) {
    }

    /**
     * @param array<string, mixed> $node
     */
    public static function fromGraphQL(array $node, string $repository): self
    {
        $author = $node['author'] ?? null;
        $reviews = $node['reviews']['nodes'] ?? [];
        $number = $node['number'] ?? null;
        $createdAt = $node['createdAt'] ?? null;

        return new self(
            is_int($number) ? $number : 0,
            Person::fromGraphQL(is_array($author) ? $author : null),
            $repository,
            is_string($createdAt) ? $createdAt : null,
            Review::fromGraphQLNodes(is_array($reviews) ? $reviews : []),
        );
    }

    /**
     * @param array<string, mixed> $stored
     */
    public static function fromStored(array $stored): self
    {
        $number = $stored['number'] ?? null;
        $repository = $stored['repository'] ?? null;
        $createdAt = $stored['createdAt'] ?? null;
        $reviewers = $stored['reviewers'] ?? null;

        return new self(
            is_int($number) ? $number : 0,
            Person::fromProfile($stored),
            is_string($repository) ? $repository : '',
            is_string($createdAt) ? $createdAt : null,
            Review::fromStoredNodes(is_array($reviewers) ? $reviewers : []),
        );
    }

    /**
     * @return array{login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, number: int, repository: string, createdAt: string|null, reviewers: array<array{login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, submittedAt: string|null}>}
     */
    public function toArray(): array
    {
        return [
            ...$this->author->toArray(),
            'number' => $this->number,
            'repository' => $this->repository,
            'createdAt' => $this->createdAt,
            'reviewers' => array_map(static fn (Review $review): array => $review->toArray(), $this->reviews),
        ];
    }
}
