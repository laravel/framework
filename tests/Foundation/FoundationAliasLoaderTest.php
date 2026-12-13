<?php

namespace Illuminate\Tests\Foundation;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FoundationAliasLoaderTest extends TestCase
{
    public function setUp(): void
    {
        AliasLoader::setInstance(null);
        AliasLoader::setFacadeNamespace('Facades\\');
    }

    public function testLoaderCanBeCreatedAndRegisteredOnce()
    {
        $loader = AliasLoader::getInstance(['foo' => 'bar']);

        $this->assertEquals(['foo' => 'bar'], $loader->getAliases());
        $this->assertFalse($loader->isRegistered());
        $loader->register();

        $this->assertTrue($loader->isRegistered());
    }

    public function testGetInstanceCreatesOneInstance()
    {
        $loader = AliasLoader::getInstance(['foo' => 'bar']);
        $this->assertSame($loader, AliasLoader::getInstance());
    }

    public function testLoaderCanBeCreatedAndRegisteredMergingAliases()
    {
        $loader = AliasLoader::getInstance(['foo' => 'bar']);
        $this->assertEquals(['foo' => 'bar'], $loader->getAliases());

        $loader = AliasLoader::getInstance(['foo2' => 'bar2']);
        $this->assertEquals(['foo2' => 'bar2', 'foo' => 'bar'], $loader->getAliases());

        // override keys
        $loader = AliasLoader::getInstance(['foo' => 'baz']);
        $this->assertEquals(['foo2' => 'bar2', 'foo' => 'baz'], $loader->getAliases());
    }

    public function testLoaderCanAliasAndLoadClasses()
    {
        $loader = AliasLoader::getInstance(['some_alias_foo_bar' => FoundationAliasLoaderStub::class]);

        $result = $loader->load('some_alias_foo_bar');

        $this->assertInstanceOf(FoundationAliasLoaderStub::class, new \some_alias_foo_bar);
        $this->assertTrue($result);

        $result2 = $loader->load('bar');
        $this->assertNull($result2);
    }

    public function testSetAlias()
    {
        $loader = AliasLoader::getInstance();
        $loader->setAliases(['some_alias_foo' => FoundationAliasLoaderStub::class]);

        $result = $loader->load('some_alias_foo');

        $fooObj = new \some_alias_foo;
        $this->assertInstanceOf(FoundationAliasLoaderStub::class, $fooObj);
        $this->assertTrue($result);
    }

    public function testFacadeStubCanBeReusedWhenAnotherProcessOpenedItFirst()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Windows does not allow replacing an open file.');
        }

        $this->withFacadeStubCache(function ($path, $makeLoader) {
            $handle = null;
            $loader = $makeLoader(function ($stub) use ($path, &$handle) {
                file_put_contents($path, $stub);
                $handle = fopen($path, 'r');
            });

            try {
                $this->assertSame($path, $loader->ensureFacadeExists('Facades\\App\\Stub'));
                $this->assertIsResource($handle);
                $this->assertSame([basename($path)], array_map('basename', glob(dirname($path).'/facade-*')));
            } finally {
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }
        });
    }

    public function testFacadeStubRenameFailureWithoutAUsableStubIsNotIgnored()
    {
        $this->withFacadeStubCache(function ($path, $makeLoader) {
            $loader = $makeLoader(fn () => mkdir($path));

            try {
                $this->expectException(RuntimeException::class);
                $loader->ensureFacadeExists('Facades\\App\\Stub');
            } finally {
                $this->assertSame([basename($path)], array_map('basename', glob(dirname($path).'/facade-*')));
            }
        });
    }

    private function withFacadeStubCache(Closure $callback): void
    {
        $storage = sys_get_temp_dir().'/'.uniqid('facade-cache-');
        $cache = $storage.'/framework/cache';
        $previous = Container::getInstance();

        mkdir($cache, 0777, true);

        try {
            (new Application)->useStoragePath($storage);

            $alias = 'Facades\\App\\Stub';
            $path = storage_path('framework/cache/facade-'.sha1($alias).'.php');

            $callback($path, fn (Closure $beforeWrite) => new class($beforeWrite) extends AliasLoader
            {
                public function __construct(private Closure $beforeWrite)
                {
                }

                public function ensureFacadeExists($alias)
                {
                    return parent::ensureFacadeExists($alias);
                }

                protected function formatFacadeStub($alias, $stub)
                {
                    $stub = parent::formatFacadeStub($alias, $stub);

                    ($this->beforeWrite)($stub);

                    return $stub;
                }
            });
        } finally {
            Container::setInstance($previous);

            (new Filesystem)->deleteDirectory($storage);
        }
    }
}

class FoundationAliasLoaderStub
{
    //
}
