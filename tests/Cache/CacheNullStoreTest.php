<?php

namespace Illuminate\Tests\Cache;

use Illuminate\Cache\NullStore;
use PHPUnit\Framework\TestCase;

final class CacheNullStoreTest extends TestCase
{
    public function testItemsCanNotBeCached(): void
    {
        $store = new NullStore;
        $store->put('foo', 'bar', 10);
        $this->assertNull($store->get('foo'));
    }

    public function testGetMultipleReturnsMultipleNulls(): void
    {
        $store = new NullStore;

        $this->assertEquals([
            'foo' => null,
            'bar' => null,
        ], $store->many([
            'foo',
            'bar',
        ]));
    }

    public function testIncrementAndDecrementReturnFalse(): void
    {
        $store = new NullStore;
        $this->assertFalse($store->increment('foo'));
        $this->assertFalse($store->decrement('foo'));
    }

    public function testTouchReturnsFalse(): void
    {
        $this->assertFalse((new NullStore)->touch('foo', 30));
    }

    public function testLocksCanBeFlushed(): void
    {
        $store = new NullStore;
        $this->assertTrue($store->flushLocks());
    }

    public function testHasSeparateLockStore(): void
    {
        $store = new NullStore;
        $this->assertFalse($store->hasSeparateLockStore());
    }
}
