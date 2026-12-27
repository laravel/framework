<?php

namespace Illuminate\Tests\Cache;

use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Redis\Factory;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CacheRedisStoreTest extends TestCase
{
    use VerifiesDoubles;

    public function testGetAndSetPrefix()
    {
        $redis = $this->getRedis();
        $this->assertSame('prefix:', $redis->getPrefix());
        $redis->setPrefix('foo');
        $this->assertSame('foo', $redis->getPrefix());
        $redis->setPrefix(null);
        $this->assertEmpty($redis->getPrefix());
    }

    public function testFlushLocksThrowsExceptionWithoutLockConnection()
    {
        $redis = $this->getRedis();

        $this->assertFalse($redis->hasSeparateLockStore());

        $this->expectException(RuntimeException::class);

        $redis->flushLocks();
    }

    protected function getRedis()
    {
        return new RedisStore(Double::for(Factory::class), 'prefix:');
    }
}
