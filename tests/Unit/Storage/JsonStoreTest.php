<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Tests\Unit\Storage;

use Guiziweb\Traces\Storage\DataFile;
use Guiziweb\Traces\Storage\JsonStore;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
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

    public function testItRejectsContentThatIsNotJsonAtAll(): void
    {
        file_put_contents($this->directory . '/' . DataFile::Issues->value, 'not json');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_issues.json is not valid JSON.');

        $this->store->read(DataFile::Issues);
    }

    public function testItRejectsValidJsonThatIsNotAnArray(): void
    {
        file_put_contents($this->directory . '/' . DataFile::Issues->value, '"a string"');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_issues.json does not contain a JSON array.');

        $this->store->read(DataFile::Issues);
    }

    public function testItReadsAListOfEntries(): void
    {
        $this->store->write(DataFile::Issues, [['number' => 1], ['number' => 2]]);

        self::assertSame([['number' => 1], ['number' => 2]], $this->store->readEntries(DataFile::Issues));
    }

    public function testItReadsEntriesNestedUnderAKey(): void
    {
        $this->store->write(DataFile::PullRequests, ['pullRequests' => [['number' => 1]]]);

        self::assertSame([['number' => 1]], $this->store->readEntries(DataFile::PullRequests, 'pullRequests'));
    }

    public function testItSkipsEntriesThatAreNotObjects(): void
    {
        $this->store->write(DataFile::Issues, [['number' => 1], 'oops', null]);

        self::assertSame([['number' => 1]], $this->store->readEntries(DataFile::Issues));
    }

    public function testItReportsAFileWhoseEntriesAreNotAList(): void
    {
        $this->store->write(DataFile::Issues, ['entries' => 'oops']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_issues.json does not hold a list of entries under "entries". Please execute `php bin/console traces:fetch:issues` again.');

        $this->store->readEntries(DataFile::Issues, 'entries');
    }

    public function testItReportsAFileThatIsNotAListAtAll(): void
    {
        file_put_contents($this->directory . '/' . DataFile::Issues->value, '{"a":1}');

        self::assertSame([], $this->store->readEntries(DataFile::Issues));
    }

    public function testItReadsAListOfNames(): void
    {
        $this->store->write(DataFile::Repositories, ['Sylius', 'RefundPlugin']);

        self::assertSame(['Sylius', 'RefundPlugin'], $this->store->readNames(DataFile::Repositories));
    }

    public function testItRefusesAListHoldingAnythingButNames(): void
    {
        $this->store->write(DataFile::Repositories, ['Sylius', ['name' => 'RefundPlugin']]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_repositories.json does not hold a list of names. Please execute `php bin/console traces:fetch:repositories` again.');

        $this->store->readNames(DataFile::Repositories);
    }

    public function testRemovingAnAbsentFileIsANoop(): void
    {
        $this->store->remove(DataFile::Issues);

        self::assertFalse($this->store->exists(DataFile::Issues));
    }

    public function testItRemovesAFileItWrote(): void
    {
        $this->store->write(DataFile::Issues, []);
        $this->store->remove(DataFile::Issues);

        self::assertFalse($this->store->exists(DataFile::Issues));
    }

    public function testItCreatesTheDirectoryOnFirstWrite(): void
    {
        $store = new JsonStore($this->directory . '/nested/deeper');

        $store->write(DataFile::Repositories, ['Sylius']);

        self::assertSame(['Sylius'], $store->read(DataFile::Repositories));

        unlink($this->directory . '/nested/deeper/' . DataFile::Repositories->value);
        rmdir($this->directory . '/nested/deeper');
        rmdir($this->directory . '/nested');
    }

    public function testItRejectsDataThatCannotBeEncoded(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_repositories.json could not be encoded');

        $this->store->write(DataFile::Repositories, [fopen('php://memory', 'r')]);
    }

    public function testItReportsAFileItCannotWrite(): void
    {
        chmod($this->directory, 0o500);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gh_repositories.json could not be written.');

        try {
            $this->store->write(DataFile::Repositories, []);
        } finally {
            chmod($this->directory, 0o700);
        }
    }

    public function testEveryFileNamesTheCommandThatProducesIt(): void
    {
        foreach (DataFile::cases() as $file) {
            self::assertStringStartsWith('traces:', $file->producedBy());
        }
    }
}
