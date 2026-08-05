<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Api;

enum Connection: string
{
    case Repositories = 'organization.repositories';
    case PullRequests = 'repository.pullRequests';
    case Issues = 'repository.issues';

    /**
     * @return array<int, string>
     */
    public function segments(): array
    {
        return explode('.', $this->value);
    }
}
