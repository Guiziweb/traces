<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Api;

use Cache\Adapter\Filesystem\FilesystemCachePool;
use Github\Client;
use League\Flysystem\Adapter\Local;
use League\Flysystem\Filesystem;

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
        $client->addCache(new FilesystemCachePool(new Filesystem(new Local($this->cacheDir))));

        if (!empty($this->ghtoken)) {
            $client->authenticate($this->ghtoken, null, Client::AUTH_ACCESS_TOKEN);
        }

        return $client;
    }
}
