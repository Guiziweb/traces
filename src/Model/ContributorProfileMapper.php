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
        $email = $user['email'] ?? null;

        if ($configuration->fieldsWhitelist !== []) {
            $user = array_intersect_key($user, $configuration->fieldsWhitelist);
        }

        if ($configuration->extractEmailDomain) {
            $user['email_domain'] = self::domainOf(is_string($email) ? $email : null);
        }

        if ($configuration->keepExcludedUsers) {
            $user['excluded'] = in_array($login, $configuration->exclusions, true);
        }

        $user['blog'] = self::absoluteUrl($user['blog'] ?? null);
        $user['contributions'] = 0;
        $user['repositories'] = [];

        return $user;
    }

    private static function domainOf(?string $email): string
    {
        if ($email === null || $email === '') {
            return '';
        }

        $at = strpos($email, '@');

        return $at === false ? $email : substr($email, $at + 1);
    }

    private static function absoluteUrl(mixed $blog): string
    {
        if (!is_string($blog) || $blog === '') {
            return '';
        }

        if (str_starts_with($blog, 'http://') || str_starts_with($blog, 'https://')) {
            return $blog;
        }

        return 'https://' . $blog;
    }
}
