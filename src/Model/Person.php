<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class Person
{
    public function __construct(
        public ?string $login,
        public ?string $name = null,
        public ?string $avatarUrl = null,
        public ?string $htmlUrl = null,
    ) {
    }

    /**
     * @param array<string, mixed>|null $node
     */
    public static function fromGraphQL(?array $node): self
    {
        return new self(
            self::text($node['login'] ?? null),
            self::text($node['name'] ?? null),
            self::text($node['avatarUrl'] ?? null),
            self::text($node['url'] ?? null),
        );
    }

    /**
     * @param array<string, scalar|null> $profile
     */
    public static function fromProfile(array $profile): self
    {
        return new self(
            self::text($profile['login'] ?? null),
            self::text($profile['name'] ?? null),
            self::text($profile['avatar_url'] ?? null),
            self::text($profile['html_url'] ?? null),
        );
    }

    /**
     * @return array{login: string|null, name: string|null, avatar_url: string|null, html_url: string|null}
     */
    public function toArray(): array
    {
        return [
            'login' => $this->login,
            'name' => $this->name,
            'avatar_url' => $this->avatarUrl,
            'html_url' => $this->htmlUrl,
        ];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
