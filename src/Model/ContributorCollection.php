<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<string, Contributor>
 */
final class ContributorCollection implements Countable, IteratorAggregate
{
    /**
     * @param array<string, Contributor> $contributors
     */
    public function __construct(
        private array $contributors = [],
        public ?string $updatedAt = null,
        public ?string $organization = null,
    ) {
    }

    /**
     * @param array<array-key, mixed> $stored
     */
    public static function fromArray(array $stored): self
    {
        $collection = new self();

        foreach ($stored as $login => $entry) {
            if (is_array($entry)) {
                $collection->contributors[(string) $login] = Contributor::fromArray($entry);

                continue;
            }

            if ($login === 'updatedAt' && is_string($entry)) {
                $collection->updatedAt = $entry;
            }

            if ($login === 'organization' && is_string($entry)) {
                $collection->organization = $entry;
            }
        }

        return $collection;
    }

    public function get(string $login): ?Contributor
    {
        return $this->contributors[$login] ?? null;
    }

    public function set(string $login, Contributor $contributor): void
    {
        $this->contributors[$login] = $contributor;
    }

    public function has(string $login): bool
    {
        return isset($this->contributors[$login]);
    }

    /**
     * @param callable(Contributor): int $metric
     */
    public function sortByDesc(callable $metric): void
    {
        uasort(
            $this->contributors,
            static fn (Contributor $a, Contributor $b): int => $metric($b) <=> $metric($a),
        );
    }

    /**
     * @param callable(Contributor): bool $predicate
     */
    public function filter(callable $predicate): void
    {
        $this->contributors = array_filter($this->contributors, $predicate);
    }

    #[\Override]
    public function count(): int
    {
        return count($this->contributors);
    }

    #[\Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->contributors);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $stored = [];
        foreach ($this->contributors as $login => $contributor) {
            $stored[$login] = $contributor->toArray();
        }

        if ($this->organization !== null) {
            $stored['organization'] = $this->organization;
        }

        if ($this->updatedAt !== null) {
            $stored['updatedAt'] = $this->updatedAt;
        }

        return $stored;
    }
}
