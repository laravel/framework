<?php

namespace Illuminate\Tests\Integration\Support;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToReadFile;
use Orchestra\Testbench\TestCase;

final class StorageFacadeTest extends TestCase
{
    public function testFake_whenDiskNotConfigured_doesNotThrowExceptionOnError(): void
    {
        $result = Storage::fake('test')->get('nonExistentFile');

        $this->assertNull($result);
    }

    public function testFake_whenThrowSetToDisk_throwsExceptionOnError(): void
    {
        Config::set('filesystems.disks.test', ['throw' => true]);

        $this->expectException(UnableToReadFile::class);
        Storage::fake('test')->get('nonExistentFile');
    }

    public function testFake_whenThrowOverwritten_usesOverwrite(): void
    {
        Config::set('filesystems.disks.test', ['throw' => true]);

        $result = Storage::fake('test', ['throw' => false])->get('nonExistentFile');
        $this->assertNull($result);
    }

    public function testPersistentFake_whenDiskNotConfigured_doesNotThrowExceptionOnError(): void
    {
        $result = Storage::persistentFake('test')->get('nonExistentFile');

        $this->assertNull($result);
    }

    public function testPersistentFake_whenThrowSetToDisk_throwsExceptionOnError(): void
    {
        Config::set('filesystems.disks.test', ['throw' => true]);

        $this->expectException(UnableToReadFile::class);
        Storage::persistentFake('test')->get('nonExistentFile');
    }

    public function testPersistentFake_whenThrowOverwritten_usesOverwrite(): void
    {
        Config::set('filesystems.disks.test', ['throw' => true]);

        $result = Storage::persistentFake('test', ['throw' => false])->get('nonExistentFile');
        $this->assertNull($result);
    }

    public function testStorageFakeMethodsWithEnums(): void
    {
        $this->assertNull(Storage::persistentFake(StorageDisk::Test)->get('nonExistentFile'));
        $this->assertNull(Storage::fake(StorageDisk::Public)->get('nonExistentFile'));
    }
}

enum StorageDisk: string
{
    case Test = 'test';
    case Public = 'public';
}
