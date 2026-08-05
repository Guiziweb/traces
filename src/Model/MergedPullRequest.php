<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Model;

final readonly class MergedPullRequest
{
    public function __construct(
        public string $authorLogin,
        public string $repository,
        public string $year,
    ) {
    }
}
