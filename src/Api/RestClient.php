<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Api;

use Github\Api\Repo;
use Github\Api\User;
use Github\Client;
use Github\Exception\RuntimeException as TransportException;
use Github\HttpClient\Message\ResponseMediator;
use Github\ResultPager;

class RestClient
{
    private readonly Client $client;

    public function __construct(GithubClientFactory $factory)
    {
        $this->client = $factory->create();
    }

    /**
     * @return array<array<string, mixed>>
     */
    public function getContributors(string $organization, string $repository): array
    {
        /** @var Repo $repo */
        $repo = $this->client->api('repo');

        return (new ResultPager($this->client))->fetchAll($repo, 'contributors', [$organization, $repository]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUser(string $login): array
    {
        /** @var User $user */
        $user = $this->client->api('user');

        return $user->show($login);
    }

    /**
     * @return array<array<string, mixed>>
     */
    public function getRepoSecurityAdvisories(string $organization, string $repository): array
    {
        $advisories = [];
        $page = 1;

        do {
            try {
                $response = $this->client->getHttpClient()->get(sprintf(
                    '/repos/%s/%s/security-advisories?per_page=100&page=%d',
                    rawurlencode($organization),
                    rawurlencode($repository),
                    $page,
                ));
            } catch (TransportException) {
                return $advisories;
            }

            /** @var array<array<string, mixed>> $content */
            $content = ResponseMediator::getContent($response);
            $advisories = array_merge($advisories, $content);
            ++$page;
        } while (count($content) === 100);

        return $advisories;
    }
}
