<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Storage;

use JsonException;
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
     * @return array<array-key, mixed>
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

        try {
            $decoded = json_decode($this->filesystem->readFile($this->path($file)), true, flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(sprintf('%s is not valid JSON.', $file->value), previous: $exception);
        }

        if (!is_array($decoded)) {
            throw new RuntimeException(sprintf('%s does not contain a JSON array.', $file->value));
        }

        return $decoded;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function readEntries(DataFile $file, ?string $key = null): array
    {
        $decoded = $this->read($file);
        $entries = $key === null ? $decoded : $decoded[$key] ?? null;

        if (!is_array($entries)) {
            throw new RuntimeException(sprintf(
                '%s does not hold a list of entries%s. Please execute `php bin/console %s` again.',
                $file->value,
                $key === null ? '' : sprintf(' under "%s"', $key),
                $file->producedBy(),
            ));
        }

        $list = [];
        foreach ($entries as $entry) {
            if (is_array($entry)) {
                $list[] = self::keyedByName($entry);
            }
        }

        return $list;
    }

    /**
     * @return list<string>
     */
    public function readNames(DataFile $file): array
    {
        $names = [];
        foreach ($this->read($file) as $name) {
            if (!is_string($name)) {
                throw new RuntimeException(sprintf(
                    '%s does not hold a list of names. Please execute `php bin/console %s` again.',
                    $file->value,
                    $file->producedBy(),
                ));
            }

            $names[] = $name;
        }

        return $names;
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

    /**
     * @param array<array-key, mixed> $entry
     *
     * @return array<string, mixed>
     */
    private static function keyedByName(array $entry): array
    {
        $named = [];
        foreach ($entry as $name => $value) {
            $named[(string) $name] = $value;
        }

        return $named;
    }
}
