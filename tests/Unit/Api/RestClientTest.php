<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Api;

use Github\Api\Repo;
use Github\Api\User;
use Github\Client;
use Github\Exception\ApiLimitExceedException;
use Github\Exception\RuntimeException as TransportException;
use Guiziweb\Traces\Api\RestClient;
use Http\Client\Common\HttpMethodsClientInterface;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RestClient::class)]
final class RestClientTest extends TestCase
{
    public function testItReturnsTheProfileGithubGives(): void
    {
        $client = $this->clientReturning(['login' => 'pamil', 'name' => 'Kamil Kokot']);

        self::assertSame(['login' => 'pamil', 'name' => 'Kamil Kokot'], (new RestClient($client))->getUser('pamil'));
    }

    public function testADeletedAccountLeavesAnEmptyProfile(): void
    {
        $client = $this->clientThrowing(new TransportException('Not Found', 404));

        self::assertSame([], (new RestClient($client))->getUser('ghost'));
    }

    public function testItStopsOnAnErrorThatIsNotAMissingResource(): void
    {
        $client = $this->clientThrowing(new TransportException('Internal Server Error', 500));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Internal Server Error');

        (new RestClient($client))->getUser('pamil');
    }

    public function testItStopsWhenTheHourlyLimitIsReached(): void
    {
        $client = $this->clientThrowing(new ApiLimitExceedException(5000));

        $this->expectException(ApiLimitExceedException::class);

        (new RestClient($client))->getUser('pamil');
    }

    public function testAMissingRepositoryLeavesNoContributor(): void
    {
        $repo = $this->createMock(Repo::class);
        $repo->method('contributors')->willThrowException(new TransportException('Not Found', 404));

        $client = $this->createMock(Client::class);
        $client->method('api')->willReturn($repo);
        $client->method('getHttpClient')->willReturn($this->createMock(HttpMethodsClientInterface::class));

        self::assertSame([], (new RestClient($client))->getContributors('Sylius', 'gone'));
    }

    public function testItStopsWhenTheContributorsCannotBeFetched(): void
    {
        $repo = $this->createMock(Repo::class);
        $repo->method('contributors')->willThrowException(new ApiLimitExceedException(5000));

        $client = $this->createMock(Client::class);
        $client->method('api')->willReturn($repo);
        $client->method('getHttpClient')->willReturn($this->createMock(HttpMethodsClientInterface::class));

        $this->expectException(ApiLimitExceedException::class);

        (new RestClient($client))->getContributors('Sylius', 'Sylius');
    }

    public function testItReadsTheAdvisoriesGithubGives(): void
    {
        $http = $this->createMock(HttpMethodsClientInterface::class);
        $http->method('get')->willReturn(new Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([['ghsa_id' => 'GHSA-1'], ['ghsa_id' => 'GHSA-2']], \JSON_THROW_ON_ERROR),
        ));

        $client = $this->createMock(Client::class);
        $client->method('getHttpClient')->willReturn($http);

        self::assertSame(
            [['ghsa_id' => 'GHSA-1'], ['ghsa_id' => 'GHSA-2']],
            (new RestClient($client))->getRepoSecurityAdvisories('Sylius', 'Sylius'),
        );
    }

    public function testAnAdvisoryEndpointThatIsGoneYieldsNothing(): void
    {
        $http = $this->createMock(HttpMethodsClientInterface::class);
        $http->method('get')->willThrowException(new TransportException('Not Found', 404));

        $client = $this->createMock(Client::class);
        $client->method('getHttpClient')->willReturn($http);

        self::assertSame([], (new RestClient($client))->getRepoSecurityAdvisories('Sylius', 'Sylius'));
    }

    public function testItStopsWhenTheAdvisoriesCannotBeFetched(): void
    {
        $http = $this->createMock(HttpMethodsClientInterface::class);
        $http->method('get')->willThrowException(new ApiLimitExceedException(5000));

        $client = $this->createMock(Client::class);
        $client->method('getHttpClient')->willReturn($http);

        $this->expectException(ApiLimitExceedException::class);

        (new RestClient($client))->getRepoSecurityAdvisories('Sylius', 'Sylius');
    }

    /**
     * @param array<string, mixed> $profile
     */
    private function clientReturning(array $profile): Client
    {
        $user = $this->createMock(User::class);
        $user->method('show')->willReturn($profile);

        $client = $this->createMock(Client::class);
        $client->method('api')->willReturn($user);

        return $client;
    }

    private function clientThrowing(TransportException $exception): Client
    {
        $user = $this->createMock(User::class);
        $user->method('show')->willThrowException($exception);

        $client = $this->createMock(Client::class);
        $client->method('api')->willReturn($user);

        return $client;
    }
}
