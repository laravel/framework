<?php

namespace Illuminate\Tests\Integration\Foundation\Console;

use Illuminate\Foundation\PackageManifest;
use Illuminate\Tests\Integration\Generators\TestCase;
use ReflectionClass;
use Symfony\Component\Console\Application as ConsoleApplication;
use Symfony\Component\HttpFoundation\Request;

use function dirname;

final class PreloadCacheCommandTest extends TestCase
{
    protected $files = [
        'bootstrap/cache/preload.php',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PackageManifest::class)->vendorPath = dirname(__DIR__, 4).'/vendor';
    }

    public function testVendorClassesLoadedWhileBootingArePreloaded()
    {
        $this->artisan('preload:cache')
            ->assertSuccessful()
            ->expectsOutputToContain('Preload file cached successfully')
            ->expectsOutputToContain('opcache.preload='.$this->app->getCachedPreloadPath());

        $preload = file_get_contents($this->app->getCachedPreloadPath());

        $this->assertStringContainsString('opcache_compile_file($file)', $preload);
        $this->assertStringContainsString(var_export((new ReflectionClass(Request::class))->getFileName(), true), $preload);
    }

    public function testConsoleAndApplicationClassesAreNotPreloaded()
    {
        $this->artisan('preload:cache')->assertSuccessful();

        $preload = file_get_contents($this->app->getCachedPreloadPath());

        $this->assertStringNotContainsString(var_export((new ReflectionClass(ConsoleApplication::class))->getFileName(), true), $preload);
        $this->assertStringNotContainsString(var_export((new ReflectionClass(self::class))->getFileName(), true), $preload);
        $this->assertStringNotContainsString(var_export((new ReflectionClass($this->app))->getFileName(), true), $preload);
    }

    public function testPreloadFileCanBeCleared()
    {
        $this->artisan('preload:cache')->assertSuccessful();

        $this->assertFileExists($this->app->getCachedPreloadPath());

        $this->artisan('preload:clear')
            ->assertSuccessful()
            ->expectsOutputToContain('Preload file cleared successfully');

        $this->assertFileDoesNotExist($this->app->getCachedPreloadPath());
    }
}
