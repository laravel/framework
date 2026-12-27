<?php

namespace Illuminate\Tests\Cache;

use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use JMac\Testing\DoubleInterface;
use JMac\Testing\Exceptions\UnknownMethodException;
use JMac\Testing\Matching\Argument;
use Mockery;
use Mockery\LegacyMockInterface;
use PHPUnit\Framework\TestCase;

final class CacheSpyMemoTest extends TestCase
{
    protected function setUp(): void
    {
        $container = new Container;

        $container->instance('config', new ConfigRepository([
            'cache' => [
                'default' => 'array',
                'stores' => [
                    'array' => [
                        'driver' => 'array',
                    ],
                ],
            ],
        ]));

        $container->instance('cache', new CacheManager($container));

        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::useMockery();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
    }

    public function test_cache_spy_works_with_memoized_cache(): void
    {
        $cache = Cache::spy();

        Cache::memo()->remember('key', 60, fn (): string => 'bar');

        $cache->shouldHaveReceived('memo')->once();
    }

    public function test_cache_spy_tracks_remember_on_memoized_cache_as_described_in_issue(): void
    {
        Cache::spy();

        $memoizedCache = Cache::memo();
        $value = $memoizedCache->remember('key', 60, fn (): string => 'bar');

        $this->assertSame('bar', $value);

        $memoizedCache->shouldHaveReceived('remember')->once()->with('key', 60, Mockery::type(Closure::class));
    }

    public function test_cache_spy_tracks_remember_calls_on_memoized_cache(): void
    {
        Cache::spy();

        $memoizedCache = Cache::memo();
        $memoizedCache->remember('key', 60, fn (): string => 'bar');

        $memoizedCache->shouldHaveReceived('remember')->once()->with('key', 60, Mockery::type(Closure::class));
    }

    public function test_cache_spy_memo_returns_spied_repository(): void
    {
        Cache::spy();

        $memoizedCache = Cache::memo();

        $this->assertInstanceOf(LegacyMockInterface::class, $memoizedCache);

        $memoizedCache->remember('key', 60, fn (): string => 'bar');

        $memoizedCache->shouldHaveReceived('remember')->once();
    }

    public function test_cache_spy_passes_through_to_the_real_cache_when_using_double(): void
    {
        Facade::useDouble();

        $cache = Cache::spy();

        $this->assertInstanceOf(DoubleInterface::class, $cache);

        Cache::memo()->remember('key', 60, fn () => 'bar');

        $this->assertSame('bar', Cache::memo()->get('key'));

        $cache->received('memo')->times(2);
    }

    public function test_cache_spy_memo_returns_double_when_using_double(): void
    {
        Facade::useDouble();

        Cache::spy();

        $memoizedCache = Cache::memo();

        $this->assertInstanceOf(DoubleInterface::class, $memoizedCache);

        $this->assertSame('bar', $memoizedCache->remember('key', 60, fn () => 'bar'));

        $memoizedCache->received('remember')->times(1)->with('key', 60, Argument::type(Closure::class));
    }

    public function test_cache_should_receive_forwarded_method_throws_when_using_double(): void
    {
        Facade::useDouble();

        $this->expectException(UnknownMethodException::class);

        Cache::shouldReceive('get');
    }
}
