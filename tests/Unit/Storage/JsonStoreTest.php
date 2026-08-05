<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Tests\Unit\Storage;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PrestaShop\Traces\Storage\DataFile;
use PrestaShop\Traces\Storage\JsonStore;
use RuntimeException;

#[CoversClass(JsonStore::class)]
#[CoversClass(DataFile::class)]
final class JsonStoreTest extends TestCase
{
    private string $directory;

    private JsonStore $store;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/traces-' . uniqid();
        mkdir($this->directory);
        $this->store = new JsonStore($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*') ?: []);
        rmdir($this->directory);
    }

    public function testItWritesAndReadsBack(): void
    {
        $this->store->write(DataFile::Repositories, ['Sylius', 'SyliusResourceBundle']);

        self::assertTrue($this->store->exists(DataFile::Repositories));
        self::assertSame(['Sylius', 'SyliusResourceBundle'], $this->store->read(DataFile::Repositories));
    }

    public function testItReportsAMissingFileWithTheCommandThatProducesIt(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_repositories.json is missing. Please execute `php bin/console traces:fetch:repositories`');

        $this->store->read(DataFile::Repositories);
    }

    public function testItRejectsContentThatIsNotAJsonArray(): void
    {
        file_put_contents($this->directory . '/' . DataFile::Issues->value, 'not json');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_issues.json does not contain a JSON array.');

        $this->store->read(DataFile::Issues);
    }

    public function testRemovingAnAbsentFileIsANoop(): void
    {
        $this->store->remove(DataFile::Issues);

        self::assertFalse($this->store->exists(DataFile::Issues));
    }
}
