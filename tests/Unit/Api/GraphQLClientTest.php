<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Api;

use Github\Api\GraphQL;
use Github\Client;
use Github\Exception\ApiLimitExceedException;
use Github\Exception\RuntimeException as TransportException;
use Guiziweb\Traces\Api\GraphQLClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\MockClock;

#[CoversClass(GraphQLClient::class)]
final class GraphQLClientTest extends TestCase
{
    public function testItRetriesWhenTheRateLimitIsHit(): void
    {
        $attempts = 0;
        $client = $this->clientCalling(function () use (&$attempts): array {
            if (++$attempts < 3) {
                throw new ApiLimitExceedException(5000);
            }

            return ['data' => ['ok' => true]];
        });

        self::assertSame(['data' => ['ok' => true]], $client->execute('query'));
        self::assertSame(3, $attempts);
    }

    public function testItGivesUpOnceTheAttemptsAreExhausted(): void
    {
        $attempts = 0;
        $client = $this->clientCalling(function () use (&$attempts): array {
            ++$attempts;

            throw new ApiLimitExceedException(5000);
        });

        $this->expectException(ApiLimitExceedException::class);

        try {
            $client->execute('query');
        } finally {
            self::assertSame(5, $attempts);
        }
    }

    public function testItGivesUpImmediatelyOnADefinitiveFailure(): void
    {
        $attempts = 0;
        $client = $this->clientCalling(function () use (&$attempts): array {
            ++$attempts;

            throw new TransportException('Could not resolve to an Organization');
        });

        $this->expectException(TransportException::class);

        try {
            $client->execute('query');
        } finally {
            self::assertSame(1, $attempts, 'a missing organization must not be retried');
        }
    }

    public function testItReportsGraphqlErrorsReturnedWithHttp200(): void
    {
        $client = $this->clientCalling(static fn (): array => ['errors' => [['message' => 'Field is invalid']]]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('GraphQL query failed: Field is invalid');

        $client->execute('query');
    }

    private function clientCalling(callable $behaviour): GraphQLClient
    {
        $api = $this->createMock(GraphQL::class);
        $api->method('execute')->willReturnCallback($behaviour);

        $github = $this->createMock(Client::class);
        $github->method('api')->willReturn($api);

        return new GraphQLClient($github, new MockClock());
    }
}
