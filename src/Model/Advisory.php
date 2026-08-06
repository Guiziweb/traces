<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

final readonly class Advisory
{
    /**
     * @param array<AdvisoryCredit> $credits
     */
    public function __construct(
        public ?string $ghsaId,
        public ?string $cveId,
        public ?string $summary,
        public ?string $severity,
        public ?string $publishedAt,
        public ?string $htmlUrl,
        public string $repository,
        public array $credits,
    ) {
    }

    /**
     * @param array<string, mixed> $node
     */
    public static function fromNode(array $node, string $repository): ?self
    {
        if (($node['withdrawn_at'] ?? null) !== null) {
            return null;
        }

        $credits = $node['credits_detailed'] ?? null;

        return new self(
            self::text($node['ghsa_id'] ?? null),
            self::text($node['cve_id'] ?? null),
            self::text($node['summary'] ?? null),
            self::text($node['severity'] ?? null),
            self::text($node['published_at'] ?? null),
            self::text($node['html_url'] ?? null),
            $repository,
            AdvisoryCredit::acceptedFromNodes(is_array($credits) ? $credits : []),
        );
    }

    /**
     * @param array<string, mixed> $stored
     */
    public static function fromStored(array $stored): self
    {
        $credits = $stored['credits'] ?? null;
        $repository = $stored['repository'] ?? null;

        return new self(
            self::text($stored['ghsa_id'] ?? null),
            self::text($stored['cve_id'] ?? null),
            self::text($stored['summary'] ?? null),
            self::text($stored['severity'] ?? null),
            self::text($stored['published_at'] ?? null),
            self::text($stored['html_url'] ?? null),
            is_string($repository) ? $repository : '',
            AdvisoryCredit::fromStoredNodes(is_array($credits) ? $credits : []),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ghsa_id' => $this->ghsaId,
            'cve_id' => $this->cveId,
            'summary' => $this->summary,
            'severity' => $this->severity,
            'published_at' => $this->publishedAt,
            'html_url' => $this->htmlUrl,
            'repository' => $this->repository,
            'credits' => array_map(static fn (AdvisoryCredit $credit): array => $credit->toArray(), $this->credits),
        ];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
