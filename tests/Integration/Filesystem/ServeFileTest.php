<?php

namespace Illuminate\Tests\Integration\Filesystem;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;

#[WithConfig('filesystems.disks.local.serve', true)]
final class ServeFileTest extends TestCase
{
    protected function setUp(): void
    {
        $this->afterApplicationCreated(function (): void {
            Storage::put('serve-file-test.txt', 'Hello World');
            Storage::put('serve-file-test.txt?pad=x', 'Hello Question');
            Storage::put('nested/folder/serve-file-test.txt', 'Hello Nested');
        });

        $this->beforeApplicationDestroyed(function (): void {
            Storage::delete([
                'serve-file-test.txt',
                'serve-file-test.txt?pad=x',
                'nested/folder/serve-file-test.txt',
            ]);
        });

        parent::setUp();
    }

    public function testItCanServeAnExistingFile(): void
    {
        $url = Storage::temporaryUrl('serve-file-test.txt', Carbon::now()->addMinute());

        $response = $this->get($url);

        $this->assertSame('Hello World', $response->streamedContent());
    }

    public function testItWill404OnMissingFile(): void
    {
        $url = Storage::temporaryUrl('serve-missing-test.txt', Carbon::now()->addMinute());

        $response = $this->get($url);

        $response->assertNotFound();
    }

    public function testItWill403OnWrongSignature(): void
    {
        $url = Storage::temporaryUrl('serve-file-test.txt', Carbon::now()->addMinute());

        $url .= 'c';

        $response = $this->get($url);

        $response->assertForbidden();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testItCanServeAFileWithUriDelimitersInThePath(): void
    {
        $url = Storage::temporaryUrl('serve-file-test.txt?pad=x', Carbon::now()->addMinute());

        $response = $this->get($url);

        $this->assertSame('Hello Question', $response->streamedContent());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testTemporaryUrlPreservesPathSeparatorsInNestedPaths(): void
    {
        $url = Storage::temporaryUrl('nested/folder/serve-file-test.txt', Carbon::now()->addMinute());

        $this->assertStringContainsString('nested/folder/serve-file-test.txt', $url);

        $response = $this->get($url);

        $this->assertSame('Hello Nested', $response->streamedContent());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testUriDelimitersInThePathCannotHideAnExpiredUrl(): void
    {
        $url = Storage::temporaryUrl('serve-file-test.txt?pad=x', Carbon::now()->subMinute());

        $response = $this->get($url);

        $response->assertForbidden();
    }
}
