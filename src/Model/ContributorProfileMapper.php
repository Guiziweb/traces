<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Model;

use Guiziweb\Traces\Config\Configuration;

final readonly class ContributorProfileMapper
{
    /**
     * @param array<array-key, mixed> $user
     *
     * @return array<string, scalar|null>
     */
    public function fromUser(array $user, Configuration $configuration): array
    {
        $login = (string) ($user['login'] ?? '');

        if ($configuration->fieldsWhitelist !== []) {
            $user = array_intersect_key($user, $configuration->fieldsWhitelist);
        }

        $profile = [];
        foreach ($user as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $profile[(string) $key] = $value;
            }
        }

        if ($configuration->keepExcludedUsers) {
            $profile['excluded'] = in_array($login, $configuration->exclusions, true);
        }

        return $profile;
    }
}
