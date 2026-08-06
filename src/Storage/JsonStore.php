<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Storage;

use RuntimeException;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

final readonly class JsonStore
{
    private Filesystem $filesystem;

    public function __construct(private string $directory)
    {
        $this->filesystem = new Filesystem();
    }

    public function exists(DataFile $file): bool
    {
        return $this->filesystem->exists($this->path($file));
    }

    /**
     * @return array<mixed>
     */
    public function read(DataFile $file): array
    {
        if (!$this->exists($file)) {
            throw new RuntimeException(sprintf(
                '%s is missing. Please execute `php bin/console %s`',
                $file->value,
                $file->producedBy(),
            ));
        }

        $decoded = json_decode($this->filesystem->readFile($this->path($file)), true);

        if (!is_array($decoded)) {
            throw new RuntimeException(sprintf('%s does not contain a JSON array.', $file->value));
        }

        return $decoded;
    }

    /**
     * @param array<mixed> $data
     */
    public function write(DataFile $file, array $data): void
    {
        $encoded = json_encode($data, \JSON_PRETTY_PRINT);

        if ($encoded === false) {
            throw new RuntimeException(sprintf('%s could not be encoded: %s', $file->value, json_last_error_msg()));
        }

        try {
            $this->filesystem->dumpFile($this->path($file), $encoded);
        } catch (IOException $exception) {
            throw new RuntimeException(sprintf('%s could not be written.', $file->value), previous: $exception);
        }
    }

    public function remove(DataFile $file): void
    {
        $this->filesystem->remove($this->path($file));
    }

    private function path(DataFile $file): string
    {
        return $this->directory . '/' . $file->value;
    }
}
