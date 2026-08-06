<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

use Guiziweb\Traces\Config\Configuration;

final readonly class ContributorProfileMapper
{
    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function fromUser(array $user, Configuration $configuration): array
    {
        $login = (string) ($user['login'] ?? '');

        if ($configuration->fieldsWhitelist !== []) {
            $user = array_intersect_key($user, $configuration->fieldsWhitelist);
        }

        if ($configuration->keepExcludedUsers) {
            $user['excluded'] = in_array($login, $configuration->exclusions, true);
        }

        $user['contributions'] = 0;
        $user['repositories'] = [];

        return $user;
    }
}
