<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Api;

use Github\Client;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

final readonly class GithubClientFactory
{
    public function __construct(
        private string $cacheDir,
        private ?string $ghtoken = null,
    ) {
    }

    public function create(): Client
    {
        $client = new Client();
        $client->addCache(new FilesystemAdapter(namespace: 'github', directory: $this->cacheDir));

        if (!empty($this->ghtoken)) {
            $client->authenticate($this->ghtoken, null, Client::AUTH_ACCESS_TOKEN);
        }

        return $client;
    }
}
