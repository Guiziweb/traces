<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Service;

use Cache\Adapter\Filesystem\FilesystemCachePool;
use Github\Api\GraphQL;
use Github\Api\Repo;
use Github\Api\User;
use Github\Client;
use Github\Exception\RuntimeException;
use Github\HttpClient\Message\ResponseMediator;
use Github\ResultPager;
use League\Flysystem\Adapter\Local;
use League\Flysystem\Filesystem;

class Github
{
    private const MAX_ATTEMPTS = 5;

    /** Seconds, multiplied by the attempt number. */
    private const RETRY_DELAY = 2;

    /** @var Client */
    protected $client;

    public function __construct(string $cacheDir, ?string $ghtoken = null)
    {
        $filesystemAdapter = new Local($cacheDir);
        $filesystem = new Filesystem($filesystemAdapter);
        $pool = new FilesystemCachePool($filesystem);

        $this->client = new Client();
        $this->client->addCache($pool);

        if (!empty($ghtoken)) {
            $this->client->authenticate($ghtoken, null, Client::AUTH_ACCESS_TOKEN);
        }
    }

    /**
     * GitHub answers HTTP 200 with an `errors` key when a query is rejected.
     *
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    public function apiSearchGraphQL(string $graphQLQuery, array $variables = []): array
    {
        /** @var GraphQL $clientGraphQL */
        $clientGraphQL = $this->client->api('graphql');

        for ($attempt = 1; ; ++$attempt) {
            try {
                $resultPage = $clientGraphQL->execute($graphQLQuery, $variables);
            } catch (RuntimeException $e) {
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw $e;
                }
                sleep(self::RETRY_DELAY * $attempt);

                continue;
            }

            if (isset($resultPage['errors'])) {
                throw new \RuntimeException(sprintf(
                    'GraphQL query failed: %s',
                    implode(', ', array_column($resultPage['errors'], 'message')),
                ));
            }

            return $resultPage;
        }
    }

    /**
     * @return array<array<string, mixed>>
     */
    public function getContributors(string $organization, string $repository): array
    {
        /** @var Repo $clientRepo */
        $clientRepo = $this->client->api('repo');

        $paginator = new ResultPager($this->client);

        return $paginator->fetchAll($clientRepo, 'contributors', [$organization, $repository]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUser(string $login): array
    {
        /** @var User $clientUser */
        $clientUser = $this->client->api('user');

        return $clientUser->show($login);
    }

    /**
     * Published security advisories of a repository (the REST endpoint only
     * exposes published ones to non-admin tokens).
     *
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
            } catch (RuntimeException $e) {
                // Repositories with advisories disabled answer 404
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
