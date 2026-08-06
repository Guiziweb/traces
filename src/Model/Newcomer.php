<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final class Newcomer
{
    public function __construct(
        public readonly Person $person,
        public readonly int $contributions,
        public string $firstContributionAt,
    ) {
    }

    public static function fromContributor(Contributor $contributor, string $mergedAt): self
    {
        return new self(
            Person::fromProfile($contributor->profile),
            $contributor->contributions,
            $mergedAt,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->person->toArray(),
            'contributions' => $this->contributions,
            'firstContributionAt' => $this->firstContributionAt,
        ];
    }
}
