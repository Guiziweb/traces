<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class AdvisoryCredit
{
    public function __construct(
        public Person $person,
        public ?string $type,
    ) {
    }

    /**
     * @param array<array-key, mixed> $nodes
     *
     * @return array<self>
     */
    public static function acceptedFromNodes(array $nodes): array
    {
        $credits = [];

        foreach ($nodes as $node) {
            if (!is_array($node) || ($node['state'] ?? null) !== 'accepted') {
                continue;
            }

            $user = $node['user'] ?? null;
            $person = Person::fromProfile(is_array($user) ? $user : []);

            if ($person->login === null || $person->login === '') {
                continue;
            }

            $type = $node['type'] ?? null;
            $credits[] = new self($person, is_string($type) ? $type : null);
        }

        return $credits;
    }

    /**
     * @param array<array-key, mixed> $nodes
     *
     * @return array<self>
     */
    public static function fromStoredNodes(array $nodes): array
    {
        $credits = [];

        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }

            $person = Person::fromProfile($node);

            if ($person->login === null || $person->login === '') {
                continue;
            }

            $type = $node['type'] ?? null;
            $credits[] = new self($person, is_string($type) ? $type : null);
        }

        return $credits;
    }

    /**
     * @return array{login: string|null, name: string|null, avatar_url: string|null, html_url: string|null, type: string|null}
     */
    public function toArray(): array
    {
        return [...$this->person->toArray(), 'type' => $this->type];
    }
}
