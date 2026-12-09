<?php

namespace Illuminate\Tests\Cache;

use ArrayIterator;
use BadMethodCallException;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\Lock;
use Illuminate\Cache\MemcachedStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\Repository;
use Illuminate\Cache\TaggedCache;
use Illuminate\Container\Container;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

class CacheRepositoryTest extends TestCase
{
    use VerifiesDoubles;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::parse(self::getTestDate()));
    }

    protected function tearDown(): void
    {
        Repository::handleUnserializableClassUsing(null);
    }

    public function testGetReturnsValueFromCache(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $this->assertSame('bar', $repo->get('foo'));
    }

    public function testGetReturnsMultipleValuesFromCacheWhenGivenAnArray(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('many')->with(['foo', 'bar'])->returns(['foo' => 'bar', 'bar' => 'baz']);
        $this->assertEquals(['foo' => 'bar', 'bar' => 'baz'], $repo->get(['foo', 'bar']));
    }

    public function testGetReturnsMultipleValuesFromCacheWhenGivenAnArrayWithDefaultValues(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('many')->with(['foo', 'bar'])->returns(['foo' => null, 'bar' => 'baz']);
        $this->assertEquals(['foo' => 'default', 'bar' => 'baz'], $repo->get(['foo' => 'default', 'bar']));
    }

    public function testGetReturnsMultipleValuesFromCacheWhenGivenAnArrayOfOneTwoThree(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('many')->with([1, 2, 3])->returns([1 => null, 2 => null, 3 => null]);
        $this->assertEquals([1 => null, 2 => null, 3 => null], $repo->get([1, 2, 3]));
    }

    public function testDefaultValueIsReturned(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->times(2)->returns(null);
        $this->assertSame('bar', $repo->get('foo', 'bar'));
        $this->assertSame('baz', $repo->get('boom', function (): string {
            return 'baz';
        }));
    }

    public function testSettingDefaultCacheTime(): void
    {
        $repo = $this->getRepository();
        $repo->setDefaultCacheTime(10);
        $this->assertEquals(10, $repo->getDefaultCacheTime());
    }

    public function testHasMethod(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $repo->getStore()->expects('get')->with('bar')->returns('bar');
        $repo->getStore()->expects('get')->with('baz')->returns(false);

        $this->assertTrue($repo->has('bar'));
        $this->assertFalse($repo->has('foo'));
        $this->assertTrue($repo->has('baz'));
    }

    public function testMissingMethod(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $repo->getStore()->expects('get')->with('bar')->returns('bar');

        $this->assertTrue($repo->missing('foo'));
        $this->assertFalse($repo->missing('bar'));
    }

    public function testRememberMethodCallsPutAndReturnsDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->returns(null);
        $repo->getStore()->expects('put')->with('foo', 'bar', 10);
        $result = $repo->remember('foo', 10, function (): string {
            return 'bar';
        });
        $this->assertSame('bar', $result);

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->times(2)->returns(null);
        $repo->getStore()->expects('put')->with('foo', 'bar', 602);
        $repo->getStore()->expects('put')->with('baz', 'qux', 598);
        $result = $repo->remember('foo', Carbon::now()->addMinutes(10)->addSeconds(2), function (): string {
            return 'bar';
        });
        $this->assertSame('bar', $result);
        $result = $repo->remember('baz', Carbon::now()->addMinutes(10)->subSeconds(2), function (): string {
            return 'qux';
        });
        $this->assertSame('qux', $result);

        // Use a callable...
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->returns(null);
        $repo->getStore()->expects('put')->with('foo', 'bar', 10);
        $result = $repo->remember('foo', function (): int {
            return 10;
        }, function (): string {
            return 'bar';
        });
        $this->assertSame('bar', $result);
    }

    public function testRememberWithWarmthReturnsCachedValue(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $repo->getStore()->expects('put')->never();

        $result = $repo->rememberWithWarmth('foo', 10, function (): void {
            $this->fail('The cache callback should not be called.');
        });

        $this->assertSame(['bar', true], $result);
    }

    public function testRememberWithWarmthCallsPutAndReturnsDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $repo->getStore()->expects('put')->with('foo', 'bar', 10);

        $result = $repo->rememberWithWarmth('foo', function ($value): int {
            $this->assertSame('bar', $value);

            return 10;
        }, function (): string {
            return 'bar';
        });

        $this->assertSame(['bar', false], $result);
    }

    public function testRememberForeverMethodCallsForeverAndReturnsDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->returns(null);
        $repo->getStore()->expects('forever')->with('foo', 'bar');
        $result = $repo->rememberForever('foo', function (): string {
            return 'bar';
        });
        $this->assertSame('bar', $result);
    }

    public function testPuttingMultipleItemsInCache(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('putMany')->with(['foo' => 'bar', 'bar' => 'baz'], 1);
        $repo->put(['foo' => 'bar', 'bar' => 'baz'], 1);
    }

    public function testSettingMultipleItemsInCacheArray(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('putMany')->with(['foo' => 'bar', 'bar' => 'baz'], 1)->returns(true);
        $result = $repo->setMultiple(['foo' => 'bar', 'bar' => 'baz'], 1);
        $this->assertTrue($result);
    }

    public function testSettingMultipleItemsInCacheIterator(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('putMany')->with(['foo' => 'bar', 'bar' => 'baz'], 1)->returns(true);
        $result = $repo->setMultiple(new ArrayIterator(['foo' => 'bar', 'bar' => 'baz']), 1);
        $this->assertTrue($result);
    }

    public function testPutWithNullTTLRemembersItemForever(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('forever')->with('foo', 'bar')->returns(true);
        $this->assertTrue($repo->put('foo', 'bar'));
    }

    public function testPutWithDatetimeInPastOrZeroSecondsRemovesOldItem(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('put')->never();
        $repo->getStore()->expects('forget')->times(2)->returns(true);
        $result = $repo->put('foo', 'bar', Carbon::now()->subMinutes(10));
        $this->assertTrue($result);
        $result = $repo->put('foo', 'bar', Carbon::now());
        $this->assertTrue($result);
    }

    public function testPutManyWithNullTTLRemembersItemsForever(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('forever')->with('foo', 'bar')->returns(true);
        $repo->getStore()->expects('forever')->with('bar', 'baz')->returns(true);
        $this->assertTrue($repo->putMany(['foo' => 'bar', 'bar' => 'baz']));
    }

    public function testAddWithStoreFailureReturnsFalse(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->returns(null);
        $repo->getStore()->expects('put')->returns(false);
        $this->assertFalse($repo->add('foo', 'bar', 60));
    }

    public function testCacheAddCallsRedisStoreAdd(): void
    {
        $store = Double::for(RedisStore::class);
        $store->expects('add')->with('k', 'v', 60)->returns(true);
        $repository = new Repository($store);
        $this->assertTrue($repository->add('k', 'v', 60));
    }

    public function testAddMethodCanAcceptDateIntervals(): void
    {
        $storeWithAdd = Double::for(RedisStore::class);
        $storeWithAdd->expects('add')->with('k', 'v', 61)->returns(true);
        $repository = new Repository($storeWithAdd);
        $this->assertTrue($repository->add('k', 'v', DateInterval::createFromDateString('61 seconds')));

        $storeWithoutAdd = Double::for(ArrayStore::class);
        $this->assertFalse(method_exists(ArrayStore::class, 'add'), 'This store should not have add method on it.');
        $storeWithoutAdd->expects('get')->with('k')->returns(null);
        $storeWithoutAdd->expects('put')->with('k', 'v', 60)->returns(true);
        $repository = new Repository($storeWithoutAdd);
        $this->assertTrue($repository->add('k', 'v', DateInterval::createFromDateString('60 seconds')));
    }

    public function testAddMethodCanAcceptDateTimeInterface(): void
    {
        $withAddStore = Double::for(RedisStore::class);
        $withAddStore->expects('add')->with('k', 'v', 61)->returns(true);
        $repository = new Repository($withAddStore);
        $this->assertTrue($repository->add('k', 'v', Carbon::now()->addSeconds(61)));

        $noAddStore = Double::for(ArrayStore::class);
        $this->assertFalse(method_exists(ArrayStore::class, 'add'), 'This store should not have add method on it.');
        $noAddStore->expects('get')->with('k')->returns(null);
        $noAddStore->expects('put')->with('k', 'v', 62)->returns(true);
        $repository = new Repository($noAddStore);
        $this->assertTrue($repository->add('k', 'v', Carbon::now()->addSeconds(62)));
    }

    public function testAddWithNullTTLRemembersItemForever(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $repo->getStore()->expects('forever')->with('foo', 'bar')->returns(true);
        $this->assertTrue($repo->add('foo', 'bar'));
    }

    public function testAddWithDatetimeInPastOrZeroSecondsReturnsImmediately(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->never();
        $repo->getStore()->expects('put')->never();
        $result = $repo->add('foo', 'bar', Carbon::now()->subMinutes(10));
        $this->assertFalse($result);
        $result = $repo->add('foo', 'bar', Carbon::now());
        $this->assertFalse($result);
        $result = $repo->add('foo', 'bar', -1);
        $this->assertFalse($result);
    }

    public static function dataProviderTestGetSeconds()
    {
        return [
            [Carbon::parse(self::getTestDate())->addMinutes(5)],
            [(new DateTime(self::getTestDate()))->modify('+5 minutes')],
            [(new DateTimeImmutable(self::getTestDate()))->modify('+5 minutes')],
            [new DateInterval('PT5M')],
            [300],
        ];
    }

    /**
     * @param  mixed  $duration
     */
    #[DataProvider('dataProviderTestGetSeconds')]
    public function testGetSeconds($duration): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('put')->with($key = 'foo', $value = 'bar', 300);
        $repo->put($key, $value, $duration);
    }

    public function testRegisterMacroWithNonStaticCall(): void
    {
        $repo = $this->getRepository();
        $repo::macro(__CLASS__, function (): string {
            return 'Taylor';
        });
        $this->assertSame('Taylor', $repo->{__CLASS__}());
    }

    public function testForgettingCacheKey(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('forget')->with('a-key')->returns(true);
        $repo->forget('a-key');
    }

    public function testRemovingCacheKey(): void
    {
        // Alias of Forget
        $repo = $this->getRepository();
        $repo->getStore()->expects('forget')->with('a-key')->returns(true);
        $repo->delete('a-key');
    }

    public function testSettingCache(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('put')->with($key = 'foo', $value = 'bar', 1)->returns(true);
        $result = $repo->set($key, $value, 1);
        $this->assertTrue($result);
    }

    public function testClearingWholeCache(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('flush')->returns(true);
        $repo->clear();
    }

    public function testGettingMultipleValuesFromCache(): void
    {
        $keys = ['key1', 'key2', 'key3'];
        $default = 5;

        $repo = $this->getRepository();
        $repo->getStore()->expects('many')->with(['key1', 'key2', 'key3'])->returns(['key1' => 1, 'key2' => null, 'key3' => null]);
        $this->assertEquals(['key1' => 1, 'key2' => 5, 'key3' => 5], $repo->getMultiple($keys, $default));
    }

    public function testRemovingMultipleKeys(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('forget')->with('a-key')->returns(true);
        $repo->getStore()->expects('forget')->with('a-second-key')->returns(true);

        $this->assertTrue($repo->deleteMultiple(['a-key', 'a-second-key']));
    }

    public function testRemovingMultipleKeysFailsIfOneFails(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('forget')->with('a-key')->returns(true);
        $repo->getStore()->expects('forget')->with('a-second-key')->returns(false);

        $this->assertFalse($repo->deleteMultiple(['a-key', 'a-second-key']));
    }

    public function testAllTagsArePassedToTaggableStore(): void
    {
        $store = Double::for(ArrayStore::class);
        $repo = new Repository($store);

        $taggedCache = Double::for(TaggedCache::class);
        $taggedCache->expects('setDefaultCacheTime');
        $store->expects('tags')->with(['foo', 'bar', 'baz'])->returns($taggedCache);
        $repo->tags('foo', 'bar', 'baz');
    }

    public function testItThrowsExceptionWhenStoreDoesNotSupportTags(): void
    {
        $this->expectException(BadMethodCallException::class);

        $store = new FileStore(new Filesystem, '/usr');
        $this->assertFalse(method_exists($store, 'tags'), 'Store should not support tagging.');
        (new Repository($store))->tags('foo');
    }

    public function testTagMethodReturnsTaggedCache(): void
    {
        $store = (new Repository(new ArrayStore()))->tags('foo');

        $this->assertInstanceOf(TaggedCache::class, $store);
    }

    public function testPossibleInputTypesToTags(): void
    {
        $repo = new Repository(new ArrayStore());

        $store = $repo->tags('foo');
        $this->assertEquals(['foo'], $store->getTags()->getNames());

        $store = $repo->tags(['foo!', 'Kangaroo']);
        $this->assertEquals(['foo!', 'Kangaroo'], $store->getTags()->getNames());

        $store = $repo->tags('r1', 'r2', 'r3');
        $this->assertEquals(['r1', 'r2', 'r3'], $store->getTags()->getNames());
    }

    public function testEventDispatcherIsPassedToStoreFromRepository(): void
    {
        $repo = new Repository(new ArrayStore());
        $repo->setEventDispatcher(new Dispatcher());

        $store = $repo->tags('foo');

        $this->assertSame($store->getEventDispatcher(), $repo->getEventDispatcher());
    }

    public function testDefaultCacheLifeTimeIsSetOnTaggableStore(): void
    {
        $repo = new Repository(new ArrayStore());
        $repo->setDefaultCacheTime(random_int(1, 100));

        $store = $repo->tags('foo');

        $this->assertSame($store->getDefaultCacheTime(), $repo->getDefaultCacheTime());
    }

    public function testFlushLocksDelegatesToStore(): void
    {
        $flushable = Double::for(RedisStore::class);
        $flushable->expects('flushLocks')->returns(true);

        $repo = new Repository($flushable);

        $this->assertTrue($repo->flushLocks());
    }

    public function testTaggableRepositoriesSupportTags(): void
    {
        $taggable = new ArrayStore;
        $taggableRepo = new Repository($taggable);

        $this->assertTrue($taggableRepo->supportsTags());
    }

    public function testNonTaggableRepositoryDoesNotSupportTags(): void
    {
        $nonTaggable = new FileStore(new Filesystem, sys_get_temp_dir());
        $nonTaggableRepo = new Repository($nonTaggable);

        $this->assertFalse($nonTaggableRepo->supportsTags());
    }

    public function testFlushableLockRepositorySupportsFlushingLocks(): void
    {
        $flushable = Double::for(RedisStore::class);
        $flushableRepo = new Repository($flushable);

        $this->assertTrue($flushableRepo->supportsFlushingLocks());
    }

    public function testNonFlushableLockRepositoryDoesNotSupportFlushingLocks(): void
    {
        $nonFlushable = Double::for(MemcachedStore::class);
        $nonFlushableRepo = new Repository($nonFlushable);

        $this->assertFalse($nonFlushableRepo->supportsFlushingLocks());
    }

    public function testItThrowsExceptionWhenStoreDoesNotSupportFlushingLocks(): void
    {
        $this->expectException(BadMethodCallException::class);

        $nonFlushable = Double::for(MemcachedStore::class);
        $nonFlushableRepo = new Repository($nonFlushable);

        $nonFlushableRepo->flushLocks();
    }

    public function testTouchWithSecondsTtlCorrectlyProxiesToStore(): void
    {
        $key = 'key';
        $ttl = 60;

        $repo = $this->getRepository();
        $repo->getStore()->expects('touch')->with($key, $ttl)->returns(true);
        $this->assertTrue($repo->touch($key, $ttl));
    }

    public function testTouchWithDatetimeTtlCorrectlyProxiesToStore(): void
    {
        $key = 'key';
        $ttl = 60;

        Carbon::setTestNow($now = Carbon::now());

        $repo = $this->getRepository();
        $repo->getStore()->expects('touch')->with($key, $ttl)->returns(true);
        $this->assertTrue($repo->touch($key, $now->addSeconds($ttl)));
    }

    public function testTouchWithDateIntervalTtlCorrectlyProxiesToStore(): void
    {
        $key = 'key';
        $ttl = 60;

        $repo = $this->getRepository();
        $repo->getStore()->expects('touch')->with($key, $ttl)->returns(true);
        $this->assertTrue($repo->touch($key, DateInterval::createFromDateString("$ttl seconds")));
    }

    public function testTouchWithDatetimeInPastOrZeroSecondsRemovesOldItem(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('touch')->never();
        $repo->getStore()->expects('forget')->times(2)->with('key')->returns(true);

        $this->assertTrue($repo->touch('key', Carbon::now()->subMinute()));
        $this->assertTrue($repo->touch('key', 0));
    }

    public function testTouchWorksWithEnumKey(): void
    {
        $ttl = 60;

        $repo = $this->getRepository();
        $repo->getStore()->expects('touch')->with('foo', $ttl)->returns(true);
        $this->assertTrue($repo->touch(TestCacheKey::FOO, $ttl));
    }

    public function testAtomicExecutesCallbackAndReturnsResult(): void
    {
        $repo = new Repository(new ArrayStore);

        $result = $repo->withoutOverlapping('foo', function (): string {
            return 'bar';
        });

        $this->assertSame('bar', $result);
    }

    public function testAtomicPassesLockAndWaitSecondsToLock(): void
    {
        $store = Double::for(Store::class, LockProvider::class);
        $repo = new Repository($store);
        $lock = Double::for(Lock::class);

        $store->expects('lock')->with('foo', 30, null)->returns($lock);
        $lock->expects('block')->with(15, Argument::type('callable'))->resolves(function ($seconds, $callback) {
            return $callback();
        });

        $result = $repo->withoutOverlapping('foo', function (): string {
            return 'bar';
        }, 30, 15);

        $this->assertSame('bar', $result);
    }

    public function testAtomicPassesOwnerToLock(): void
    {
        $store = Double::for(Store::class, LockProvider::class);
        $repo = new Repository($store);
        $lock = Double::for(Lock::class);

        $store->expects('lock')->with('foo', 10, 'my-owner')->returns($lock);
        $lock->expects('block')->with(10, Argument::type('callable'))->resolves(function ($seconds, $callback) {
            return $callback();
        });

        $result = $repo->withoutOverlapping('foo', function (): string {
            return 'bar';
        }, 10, 10, 'my-owner');

        $this->assertSame('bar', $result);
    }

    public function testAtomicThrowsOnLockTimeout(): void
    {
        $repo = new Repository(new ArrayStore);

        $repo->getStore()->lock('foo', 10)->acquire();

        $called = false;

        try {
            $repo->withoutOverlapping('foo', function () use (&$called): void {
                $called = true;
            }, 10, 0);

            $this->fail('Expected LockTimeoutException was not thrown.');
        } catch (LockTimeoutException) {
            $this->assertFalse($called);
        }
    }

    public function testTaggedCacheWorksWithEnumKey(): void
    {
        $cache = (new Repository(new ArrayStore()))->tags('test-tag');

        $cache->put(TestCacheKey::FOO, 5);
        $this->assertSame(6, $cache->increment(TestCacheKey::FOO));
        $this->assertSame(5, $cache->decrement(TestCacheKey::FOO));
    }

    public function testGetReturnsIncompleteClassWhenNoHandlerRegistered(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(unserialize(serialize(new stdClass), ['allowed_classes' => false]));

        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $repo->get('foo'));
    }

    public function testGetCallsHandlerWithKeyAndClassForIncompleteClass(): void
    {
        $class = null;
        $key = null;

        Repository::handleUnserializableClassUsing(function ($k, $c) use (&$class, &$key): void {
            $key = $k;
            $class = $c;
        });

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(unserialize(serialize(new stdClass), ['allowed_classes' => false]));
        $repo->get('foo');

        $this->assertSame('foo', $key);
        $this->assertSame('stdClass', $class);
    }

    public function testManyCallsHandlerForEachIncompleteClass(): void
    {
        $handled = [];
        Repository::handleUnserializableClassUsing(function ($key, $class) use (&$handled): void {
            $handled[] = $key;
        });

        $repo = $this->getRepository();
        $repo->getStore()->expects('many')->with(['foo', 'bar'])->returns(['foo' => unserialize(serialize(new stdClass), ['allowed_classes' => false]), 'bar' => 'baz']);
        $repo->many(['foo', 'bar']);

        $this->assertSame(['foo'], $handled);
    }

    protected function getRepository()
    {
        $dispatcher = new Dispatcher(new Container);
        $repository = new Repository(Double::for(Store::class));

        $repository->setEventDispatcher($dispatcher);

        return $repository;
    }

    protected static function getTestDate()
    {
        return '2030-07-25 12:13:14 UTC';
    }

    public function testItGetsAsString(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $this->assertSame('bar', $repo->string('foo'));
    }

    public function testItGetsAsStringWithDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $this->assertSame('default', $repo->string('foo', 'default'));
    }

    public function testItThrowsExceptionWhenGettingNonStringAsString(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Cache value for key [foo] must be a string, integer given.'));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(123);
        $repo->string('foo');
    }

    public function testItGetsAsInteger(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(123);
        $this->assertSame(123, $repo->integer('foo'));
    }

    public function testItGetsAsIntegerWithDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $this->assertSame(456, $repo->integer('foo', 456));
    }

    public function testItGetsAsIntegerFromNumericString(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('123');
        $this->assertSame(123, $repo->integer('foo'));
    }

    public function testItThrowsExceptionWhenGettingNonIntegerAsInteger(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Cache value for key [foo] must be an integer, string given.'));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $repo->integer('foo');
    }

    public function testItThrowsExceptionWhenGettingFloatStringAsInteger(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Cache value for key [foo] must be an integer, string given.'));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('1.5');
        $repo->integer('foo');
    }

    public function testItGetsAsFloat(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(1.5);
        $this->assertSame(1.5, $repo->float('foo'));
    }

    public function testItGetsAsFloatWithDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $this->assertSame(2.5, $repo->float('foo', 2.5));
    }

    public function testItGetsAsFloatFromNumericString(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('1.5');
        $this->assertSame(1.5, $repo->float('foo'));
    }

    public function testItThrowsExceptionWhenGettingNonFloatAsFloat(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Cache value for key [foo] must be a float, string given.'));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $repo->float('foo');
    }

    public function testItGetsAsBoolean(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(true);
        $this->assertTrue($repo->boolean('foo'));
    }

    public function testItGetsAsBooleanWithDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $this->assertFalse($repo->boolean('foo', false));
    }

    public function testItThrowsExceptionWhenGettingNonBooleanAsBoolean(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Cache value for key [foo] must be a boolean, string given.'));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $repo->boolean('foo');
    }

    public function testItGetsAsArray(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(['bar', 'baz']);
        $this->assertSame(['bar', 'baz'], $repo->array('foo'));
    }

    public function testItGetsAsArrayWithDefault(): void
    {
        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns(null);
        $this->assertSame(['default'], $repo->array('foo', ['default']));
    }

    public function testItThrowsExceptionWhenGettingNonArrayAsArray(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Cache value for key [foo] must be an array, string given.'));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns('bar');
        $repo->array('foo');
    }

    public static function typedGetterTypeMismatchProvider()
    {
        return [
            ['string', 123, 'Cache value for key [foo] must be a string, integer given.'],
            ['integer', 'bar', 'Cache value for key [foo] must be an integer, string given.'],
            ['float', 'bar', 'Cache value for key [foo] must be a float, string given.'],
            ['boolean', 'bar', 'Cache value for key [foo] must be a boolean, string given.'],
            ['array', 'bar', 'Cache value for key [foo] must be an array, string given.'],
        ];
    }

    #[DataProvider('typedGetterTypeMismatchProvider')]
    public function testTypedGettersReportTypeMismatchesForEnumKeys($method, $value, $message): void
    {
        $this->expectExceptionObject(new InvalidArgumentException($message));

        $repo = $this->getRepository();
        $repo->getStore()->expects('get')->with('foo')->returns($value);
        $repo->{$method}(TestCacheKey::FOO);
    }
}

enum TestCacheKey: string
{
    case FOO = 'foo';
}
