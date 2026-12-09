<?php

namespace Illuminate\Tests\Console\Scheduling;

use Illuminate\Cache\ArrayLock;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Cache\StorageStore;
use Illuminate\Console\Scheduling\CacheEventMutex;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Tests\Cache\Fixtures\ArrayFilesystem;
use Illuminate\Tests\Console\Fixtures\FakeCacheFactory;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class CacheEventMutexTest extends TestCase
{
    use VerifiesDoubles;

    /**
     * @var \Illuminate\Console\Scheduling\CacheEventMutex
     */
    protected $cacheMutex;

    /**
     * @var \Illuminate\Console\Scheduling\Event
     */
    protected $event;

    /**
     * @var \Illuminate\Tests\Console\Fixtures\FakeCacheFactory
     */
    protected $cacheFactory;

    protected function setUp(): void
    {
        $this->cacheMutex = new CacheEventMutex($this->cacheFactory = new FakeCacheFactory);
        $this->event = new Event($this->cacheMutex, 'command');
    }

    protected function storageRepository()
    {
        return new Repository(new StorageStore(new ArrayFilesystem, 'cache'));
    }

    public function testPreventOverlap(): void
    {
        $this->cacheFactory->repository = $this->storageRepository();

        $this->assertTrue($this->cacheMutex->create($this->event));
    }

    public function testCustomConnection(): void
    {
        $this->cacheFactory->repository = $this->storageRepository();
        $this->cacheMutex->useStore('test');

        $this->assertTrue($this->cacheMutex->create($this->event));
        $this->assertSame('test', $this->cacheFactory->name);
    }

    public function testPreventOverlapFails(): void
    {
        $repository = $this->storageRepository();
        $repository->add($this->event->mutexName(), true, 60);
        $this->cacheFactory->repository = $repository;

        $this->assertFalse($this->cacheMutex->create($this->event));
    }

    public function testOverlapsForNonRunningTask(): void
    {
        $this->cacheFactory->repository = $this->storageRepository();

        $this->assertFalse($this->cacheMutex->exists($this->event));
    }

    public function testOverlapsForRunningTask(): void
    {
        $repository = $this->storageRepository();
        $repository->add($this->event->mutexName(), true, 60);
        $this->cacheFactory->repository = $repository;

        $this->assertTrue($this->cacheMutex->exists($this->event));
    }

    public function testResetOverlap(): void
    {
        $repository = $this->storageRepository();
        $repository->add($this->event->mutexName(), true, 60);
        $this->cacheFactory->repository = $repository;

        $this->cacheMutex->forget($this->event);

        $this->assertFalse($repository->has($this->event->mutexName()));
    }

    public function testPreventOverlapWithLockProvider(): void
    {
        $this->cacheFactory->repository = new Repository(new ArrayStore);

        $this->assertTrue($this->cacheMutex->create($this->event));
    }

    public function testPreventOverlapFailsWithLockProvider(): void
    {
        $this->cacheFactory->repository = new Repository(new ArrayStore);

        // first create the lock, so we can test that the next call fails.
        $this->cacheMutex->create($this->event);

        $this->assertFalse($this->cacheMutex->create($this->event));
    }

    public function testOverlapsForNonRunningTaskWithLockProvider(): void
    {
        $this->cacheFactory->repository = new Repository(new ArrayStore);

        $this->assertFalse($this->cacheMutex->exists($this->event));
    }

    public function testOverlapsForRunningTaskWithLockProvider(): void
    {
        $this->cacheFactory->repository = new Repository(new ArrayStore);

        $this->cacheMutex->create($this->event);

        $this->assertTrue($this->cacheMutex->exists($this->event));
    }

    public function testCheckingForOverlapDoesNotAcquireLockWithLockProvider(): void
    {
        $store = new class extends ArrayStore
        {
            public $acquisitions = 0;

            public function lock($name, $seconds = 0, $owner = null)
            {
                return new class($this, $name, $seconds, $owner) extends ArrayLock
                {
                    public function acquire()
                    {
                        $this->store->acquisitions++;

                        return parent::acquire();
                    }
                };
            }
        };

        $this->cacheFactory->repository = new Repository($store);

        $this->assertFalse($this->cacheMutex->exists($this->event));
        $this->assertSame(0, $store->acquisitions);
    }

    public function testOverlapsForRunningTaskWithLockThatCannotReportWhetherItIsLocked(): void
    {
        $lock = Double::for(Lock::class);
        $lock->expects('get')->returns(false);

        $store = Double::for(ArrayStore::class);
        $store->expects('lock')->with($this->event->mutexName(), $this->event->expiresAt * 60)->returns($lock->instance());

        $this->cacheFactory->repository = new Repository($store->instance());

        $this->assertTrue($this->cacheMutex->exists($this->event));
    }

    public function testResetOverlapWithLockProvider(): void
    {
        $this->cacheFactory->repository = new Repository(new ArrayStore);

        $this->cacheMutex->create($this->event);

        $this->cacheMutex->forget($this->event);

        $this->assertFalse($this->cacheMutex->exists($this->event));
    }
}
