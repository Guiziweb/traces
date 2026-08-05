<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Api;

use Github\Api\GraphQL;
use Github\Client;
use Github\Exception\RuntimeException as TransportException;
use RuntimeException;
use Symfony\Component\Clock\ClockInterface;

class GraphQLClient
{
    private const MAX_ATTEMPTS = 5;

    private const RETRY_DELAY = 2;

    private readonly Client $client;

    public function __construct(GithubClientFactory $factory, private readonly ClockInterface $clock)
    {
        $this->client = $factory->create();
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    public function execute(string $query, array $variables = []): array
    {
        /** @var GraphQL $api */
        $api = $this->client->api('graphql');

        for ($attempt = 1; ; ++$attempt) {
            try {
                $response = $api->execute($query, $variables);
            } catch (TransportException $exception) {
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw $exception;
                }

                $this->clock->sleep(self::RETRY_DELAY * $attempt);

                continue;
            }

            if (isset($response['errors'])) {
                throw new RuntimeException(sprintf(
                    'GraphQL query failed: %s',
                    implode(', ', array_column($response['errors'], 'message')),
                ));
            }

            return $response;
        }
    }
}
