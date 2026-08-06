<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Api;

use Github\Api\GraphQL;
use Github\Client;
use Github\Exception\ApiLimitExceedException;
use RuntimeException;
use Symfony\Component\Clock\ClockInterface;

class GraphQLClient
{
    private const int MAX_ATTEMPTS = 5;

    private const int RETRY_DELAY = 2;

    public function __construct(
        private readonly Client $client,
        private readonly ClockInterface $clock,
    ) {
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
                return self::checked($api->execute($query, $variables));
            } catch (ApiLimitExceedException $exception) {
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw $exception;
                }

                $this->clock->sleep(self::RETRY_DELAY * $attempt);
            }
        }
    }

    /**
     * @param array<array-key, mixed> $response
     *
     * @return array<string, mixed>
     */
    private static function checked(array $response): array
    {
        $errors = $response['errors'] ?? null;

        if (is_array($errors)) {
            throw new RuntimeException(sprintf(
                'GraphQL query failed: %s',
                implode(', ', array_column($errors, 'message')),
            ));
        }

        $checked = [];
        foreach ($response as $key => $value) {
            $checked[(string) $key] = $value;
        }

        return $checked;
    }
}
