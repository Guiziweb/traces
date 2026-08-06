<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class Review
{
    public function __construct(
        public Person $reviewer,
        public ?string $submittedAt,
    ) {
    }

    /**
     * @param array<array<string, mixed>> $nodes
     *
     * @return array<self>
     */
    public static function fromGraphQLNodes(array $nodes): array
    {
        $reviews = [];

        foreach ($nodes as $node) {
            $author = $node['author'] ?? null;
            $reviewer = Person::fromGraphQL(is_array($author) ? $author : null);

            if ($reviewer->login === null || isset($reviews[$reviewer->login])) {
                continue;
            }

            $submittedAt = $node['submittedAt'] ?? null;
            $reviews[$reviewer->login] = new self($reviewer, is_string($submittedAt) ? $submittedAt : null);
        }

        return array_values($reviews);
    }

    /**
     * @param array<array-key, mixed> $stored
     *
     * @return array<self>
     */
    public static function fromStoredNodes(array $stored): array
    {
        $reviews = [];

        foreach ($stored as $node) {
            if (!is_array($node)) {
                continue;
            }

            $submittedAt = $node['submittedAt'] ?? null;
            $reviews[] = new self(Person::fromProfile($node), is_string($submittedAt) ? $submittedAt : null);
        }

        return $reviews;
    }

    /**
     * @return array{login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, submittedAt: string|null}
     */
    public function toArray(): array
    {
        return [...$this->reviewer->toArray(), 'submittedAt' => $this->submittedAt];
    }
}
