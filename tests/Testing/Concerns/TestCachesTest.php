<?php

namespace Illuminate\Tests\Testing\Concerns;

use Generator;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\ParallelTesting as ParallelTestingFacade;
use Illuminate\Testing\Concerns\TestCaches;
use Illuminate\Testing\ParallelTesting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

final class TestCachesTest extends TestCase
{
    protected function setUp(): void
    {
        Container::setInstance($container = new Container);

        Facade::setFacadeApplication($container);
        ParallelTestingFacade::clearResolvedInstance();

        $container->singleton('config', fn (): Config => new Config([
            'cache' => [
                'prefix' => 'myapp_cache_',
            ],
        ]));

        $container->singleton(ParallelTesting::class, fn ($app): ParallelTesting => new ParallelTesting($app));

        $_SERVER['LARAVEL_PARALLEL_TESTING'] = 1;
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        ParallelTestingFacade::clearResolvedInstance();
        Facade::setFacadeApplication(null);

        unset($_SERVER['LARAVEL_PARALLEL_TESTING']);

        // Reset static property between tests
        $instance = new class
        {
            use TestCaches;

            public $app;

            public function __construct()
            {
                $this->app = Container::getInstance() ?? new Container;
            }
        };

        (new ReflectionProperty($instance::class, 'originalCachePrefix'))->setValue(null, null);
    }

    #[DataProvider('cachePrefixes')]
    public function testCachePrefixAppendsToken(string $prefix, string $token, string $expected): void
    {
        Container::getInstance()['config']->set('cache.prefix', $prefix);
        Container::getInstance()->make(ParallelTesting::class)->resolveTokenUsing(fn (): string => $token);

        $this->assertSame($expected, $this->getParallelSafeCachePrefix());
    }

    public static function cachePrefixes(): Generator
    {
        yield 'with prefix' => ['myapp_cache_', '5', 'myapp_cache_test_5_'];
        yield 'empty prefix' => ['', '3', 'test_3_'];
    }

    public function testCachePrefixPreservesOriginalPrefix(): void
    {
        Container::getInstance()->make(ParallelTesting::class)->resolveTokenUsing(fn (): string => '1');

        $this->getParallelSafeCachePrefix();

        Container::getInstance()->make(ParallelTesting::class)->resolveTokenUsing(fn (): string => '2');

        $this->assertSame('myapp_cache_test_2_', $this->getParallelSafeCachePrefix());
    }

    public function testSwitchToCachePrefixUpdatesConfig(): void
    {
        $this->switchToCachePrefix('new_prefix_');

        $this->assertSame('new_prefix_', Container::getInstance()['config']->get('cache.prefix'));
    }

    public function testBootTestCacheRegistersSetUpTestCaseCallback(): void
    {
        Container::getInstance()->make(ParallelTesting::class)->resolveTokenUsing(fn (): string => '7');

        $instance = $this->makeTestCachesInstance();

        (new ReflectionProperty($instance::class, 'originalCachePrefix'))->setValue(null, null);

        $method = new ReflectionMethod($instance, 'bootTestCache');
        $method->invoke($instance);

        $parallelTesting = Container::getInstance()->make(ParallelTesting::class);
        $setUpCallbacks = (new ReflectionProperty($parallelTesting, 'setUpTestCaseCallbacks'))->getValue($parallelTesting);

        $this->assertCount(1, $setUpCallbacks);
    }

    public function testBootTestCacheSkipsIsolationIfOptedOut(): void
    {
        Container::getInstance()->make(ParallelTesting::class)->resolveTokenUsing(fn (): string => '7');

        $instance = $this->makeTestCachesInstance();

        (new ReflectionProperty($instance::class, 'originalCachePrefix'))->setValue(null, null);
        (new ReflectionMethod($instance, 'bootTestCache'))->invoke($instance);

        $_SERVER['LARAVEL_PARALLEL_TESTING_WITHOUT_CACHE'] = 1;

        Container::getInstance()->make(ParallelTesting::class)->callSetUpTestCaseCallbacks(new class {
        });

        $this->assertSame('myapp_cache_', Container::getInstance()['config']->get('cache.prefix'));

        unset($_SERVER['LARAVEL_PARALLEL_TESTING_WITHOUT_CACHE']);
    }

    public function testSwitchToCachePrefixDoesNotRemoveResolvedDrivers(): void
    {
        $container = Container::getInstance();

        $container->singleton('cache', fn ($app): \Illuminate\Cache\CacheManager => new \Illuminate\Cache\CacheManager($app));

        $container['config']->set('cache.default', 'array');
        $container['config']->set('cache.stores.array', ['driver' => 'array']);

        $driver = $container['cache']->driver();

        $this->switchToCachePrefix('new_prefix_');

        $this->assertSame($driver, $container['cache']->driver());
    }

    protected function getParallelSafeCachePrefix(): mixed
    {
        $instance = $this->makeTestCachesInstance();

        (new ReflectionProperty($instance::class, 'originalCachePrefix'))->setValue(null, null);

        $method = new ReflectionMethod($instance, 'parallelSafeCachePrefix');

        return $method->invoke($instance);
    }

    protected function switchToCachePrefix($prefix): void
    {
        $instance = $this->makeTestCachesInstance();

        $method = new ReflectionMethod($instance, 'switchToCachePrefix');
        $method->invoke($instance, $prefix);
    }

    protected function makeTestCachesInstance(): object
    {
        return new class
        {
            use TestCaches;

            public $app;

            public function __construct()
            {
                $this->app = Container::getInstance();
            }
        };
    }
}
