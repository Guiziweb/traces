<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class Issue
{
    public function __construct(
        public int $number,
        public Person $author,
        public string $repository,
        public ?string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $node
     */
    public static function fromGraphQL(array $node): self
    {
        $author = $node['author'] ?? null;
        $repository = $node['repository'] ?? null;
        $number = $node['number'] ?? null;
        $createdAt = $node['createdAt'] ?? null;
        $name = is_array($repository) ? ($repository['name'] ?? null) : null;

        return new self(
            is_int($number) ? $number : 0,
            Person::fromGraphQL(is_array($author) ? $author : null),
            is_string($name) ? $name : '',
            is_string($createdAt) ? $createdAt : null,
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

        return new self(
            is_int($number) ? $number : 0,
            Person::fromProfile($stored),
            is_string($repository) ? $repository : '',
            is_string($createdAt) ? $createdAt : null,
        );
    }

    /**
     * @return array{login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, number: int, repository: string, createdAt: string|null}
     */
    public function toArray(): array
    {
        return [
            ...$this->author->toArray(),
            'number' => $this->number,
            'repository' => $this->repository,
            'createdAt' => $this->createdAt,
        ];
    }
}
