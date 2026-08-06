<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Storage;

use RuntimeException;

final readonly class JsonStore
{
    public function __construct(private string $directory)
    {
    }

    public function exists(DataFile $file): bool
    {
        return is_readable($this->path($file));
    }

    /**
     * @return array<mixed>
     */
    public function read(DataFile $file): array
    {
        $path = $this->path($file);
        $raw = @file_get_contents($path);

        if ($raw === false) {
            throw new RuntimeException(sprintf(
                '%s is missing. Please execute `php bin/console %s`',
                $file->value,
                $file->producedBy(),
            ));
        }

        $decoded = json_decode($raw, true);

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

        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new RuntimeException(sprintf('%s could not be created.', $this->directory));
        }

        if (file_put_contents($this->path($file), $encoded) === false) {
            throw new RuntimeException(sprintf('%s could not be written.', $file->value));
        }
    }

    public function remove(DataFile $file): void
    {
        $path = $this->path($file);

        if (is_file($path)) {
            unlink($path);
        }
    }

    private function path(DataFile $file): string
    {
        return $this->directory . '/' . $file->value;
    }
}
