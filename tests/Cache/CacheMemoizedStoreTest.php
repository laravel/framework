<?php

namespace Illuminate\Tests\Cache;

use BadMethodCallException;
use Carbon\CarbonInterval;
use Illuminate\Cache\ApcStore;
use Illuminate\Cache\ApcWrapper;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\MemoizedStore;
use Illuminate\Cache\NullStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class CacheMemoizedStoreTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function testTouchExtendsTtl(): void
    {
        $store = new MemoizedStore('test', new Repository(new ArrayStore));

        Carbon::setTestNow($now = Carbon::now());

        $store->put('foo', 'bar', 30);
        $store->touch('foo', 60);

        Carbon::setTestNow($now->addSeconds(45));

        $this->assertSame('bar', $store->get('foo'));
    }

    public function testLocksCanBeFlushedWhenUnderlyingStoreSupportsIt(): void
    {
        $store = new MemoizedStore('test', new Repository(new ArrayStore));
        $this->assertTrue($store->flushLocks());
    }

    public function testFlushLocksThrowsWhenUnderlyingStoreDoesNotSupportIt(): void
    {
        $this->expectException(BadMethodCallException::class);

        $stub = new ApcStore(new ApcWrapper);
        (new MemoizedStore('test', new Repository($stub)))->flushLocks();
    }

    public function testHasSeparateLockStoreDelegatestoUnderlyingStore(): void
    {
        $withSeparate = new MemoizedStore('test', new Repository(new ArrayStore));
        $this->assertTrue($withSeparate->hasSeparateLockStore());

        $withoutSeparate = new MemoizedStore('test', new Repository(new NullStore));
        $this->assertFalse($withoutSeparate->hasSeparateLockStore());
    }

    public function testMemoizedValueExpiresAfterTtl(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repository = new Repository(new ArrayStore);
        $repository->put('name', 'Tim', 600);

        $store = new MemoizedStore('test', $repository, 300);

        $this->assertSame('Tim', $store->get('name'));

        $repository->put('name', 'Taylor', 600);

        // Before TTL expires, memoized value is returned
        Carbon::setTestNow($now->copy()->addSeconds(299));
        $this->assertSame('Tim', $store->get('name'));

        // After TTL expires, fresh value is retrieved from underlying repository
        Carbon::setTestNow($now->copy()->addSeconds(300));
        $this->assertSame('Taylor', $store->get('name'));
    }

    public function testMemoizedNullValueExpiresAfterTtl(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repository = new Repository(new ArrayStore);
        $store = new MemoizedStore('test', $repository, 60);

        $this->assertNull($store->get('name'));

        $repository->put('name', 'Taylor', 600);

        Carbon::setTestNow($now->copy()->addSeconds(30));
        $this->assertNull($store->get('name'));

        Carbon::setTestNow($now->copy()->addSeconds(60));
        $this->assertSame('Taylor', $store->get('name'));
    }

    public function testManyRespectsTtlPerKey(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repository = new Repository(new ArrayStore);
        $repository->put('a', 'first-a', 600);
        $repository->put('b', 'first-b', 600);

        $store = new MemoizedStore('test', $repository, 60);

        // Memoize 'a' at t=0
        $this->assertSame('first-a', $store->get('a'));

        // Memoize 'b' at t=30
        Carbon::setTestNow($now->copy()->addSeconds(30));
        $this->assertSame('first-b', $store->get('b'));

        $repository->put('a', 'second-a', 600);
        $repository->put('b', 'second-b', 600);

        // At t=60, 'a' has expired while 'b' is still memoized
        Carbon::setTestNow($now->copy()->addSeconds(60));
        $this->assertSame(['a' => 'second-a', 'b' => 'first-b'], $store->many(['a', 'b']));

        // At t=90, 'b' has also expired
        Carbon::setTestNow($now->copy()->addSeconds(90));
        $this->assertSame(['a' => 'second-a', 'b' => 'second-b'], $store->many(['a', 'b']));
    }

    public function testMemoizedValueAcceptsDateIntervalTtl(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repository = new Repository(new ArrayStore);
        $repository->put('name', 'Tim', 600);

        $store = new MemoizedStore('test', $repository, CarbonInterval::minutes(5));

        $this->assertSame('Tim', $store->get('name'));

        $repository->put('name', 'Taylor', 600);

        Carbon::setTestNow($now->copy()->addMinutes(4));
        $this->assertSame('Tim', $store->get('name'));

        Carbon::setTestNow($now->copy()->addMinutes(5));
        $this->assertSame('Taylor', $store->get('name'));
    }

    public function testZeroOrNegativeTtlDoesNotMemoize(): void
    {
        $repository = new Repository(new ArrayStore);
        $repository->put('name', 'Tim', 600);

        $store = new MemoizedStore('test', $repository, 0);

        $this->assertSame('Tim', $store->get('name'));

        $repository->put('name', 'Taylor', 600);

        $this->assertSame('Taylor', $store->get('name'));
    }

    public function testTaggedMemoizedCacheRespectsTtl(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repository = new Repository(new ArrayStore);
        $repository->tags(['users'])->put('name', 'Tim', 600);

        $store = new MemoizedStore('test', $repository, 60);
        $tagged = $store->tags(['users']);

        $this->assertSame('Tim', $tagged->get('name'));

        $repository->tags(['users'])->put('name', 'Taylor', 600);

        Carbon::setTestNow($now->copy()->addSeconds(59));
        $this->assertSame('Tim', $tagged->get('name'));

        Carbon::setTestNow($now->copy()->addSeconds(60));
        $this->assertSame('Taylor', $tagged->get('name'));
    }

    public function testCacheManagerMemoAcceptsTtlParameter(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $app = new Container;
        $app['config'] = [
            'cache.default' => 'array',
            'cache.stores.array' => [
                'driver' => 'array',
                'serialize' => false,
            ],
        ];

        $manager = new CacheManager($app);
        $manager->store()->put('name', 'Tim', 600);

        $this->assertSame('Tim', $manager->memo(ttl: 300)->get('name'));
        $this->assertSame('Tim', $manager->memo()->get('name'));

        $manager->store()->put('name', 'Taylor', 600);

        // Before TTL expires, both return memoized value
        Carbon::setTestNow($now->copy()->addSeconds(299));
        $this->assertSame('Tim', $manager->memo(ttl: 300)->get('name'));
        $this->assertSame('Tim', $manager->memo()->get('name'));

        // After TTL expires, ttl-scoped memo refreshes while non-ttl memo stays cached
        Carbon::setTestNow($now->copy()->addSeconds(300));
        $this->assertSame('Taylor', $manager->memo(ttl: 300)->get('name'));
        $this->assertSame('Tim', $manager->memo()->get('name'));
    }
}
