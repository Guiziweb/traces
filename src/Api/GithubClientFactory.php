<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Api;

use Github\AuthMethod;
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

        if ($this->ghtoken !== null && $this->ghtoken !== '') {
            $client->authenticate($this->ghtoken, null, AuthMethod::ACCESS_TOKEN);
        }

        return $client;
    }
}
