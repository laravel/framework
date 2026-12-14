<?php

namespace Illuminate\Tests\Cache;

use Illuminate\Cache\RedisStore;
use Illuminate\Cache\RedisTaggedCache;
use Illuminate\Cache\RedisTagSet;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\PhpRedisConnection;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CacheRedisTaggedCacheTest extends TestCase
{
    use VerifiesDoubles;

    #[DataProvider('successfulWrites')]
    public function testTagEntriesAreRegisteredAfterSuccessfulWrites(string $method, array $arguments, string $storeMethod, array $storeArguments, array $tagArguments, mixed $result)
    {
        [$cache, $store, $tags, $itemKey] = $this->getCache();

        $calls = [];

        $store->expects($storeMethod)
            ->with($itemKey, ...$storeArguments)
            ->resolves(function () use (&$calls, $result) {
                $calls[] = 'store';

                return $result;
            });

        $tags->expects('addEntry')
            ->with($itemKey, ...$tagArguments)
            ->resolves(function () use (&$calls): void {
                $calls[] = 'tags';
            });

        $this->assertSame($result, $cache->{$method}('key', ...$arguments));
        $this->assertSame(['store', 'tags'], $calls);
    }

    public static function successfulWrites(): array
    {
        return [
            'put' => ['put', ['value', 60], 'put', ['value', 60], [60], true],
            'forever' => ['forever', ['value'], 'forever', ['value'], [], true],
            'add' => ['add', ['value', 60], 'add', ['value', 60], [60], true],
            'increment' => ['increment', [2], 'increment', [2], [null, 'NX'], 2],
            'decrement' => ['decrement', [2], 'decrement', [2], [null, 'NX'], -2],
            'touch' => ['touch', [60], 'touch', [60], [60], true],
        ];
    }

    #[DataProvider('failedWrites')]
    public function testFailedWritesDoNotRegisterTagEntries(string $method, array $arguments, string $storeMethod, array $storeArguments)
    {
        [$cache, $store, $tags, $itemKey] = $this->getCache();

        $store->expects($storeMethod)->with($itemKey, ...$storeArguments)->returns(false);

        $tags->expects('addEntry')->never();

        $this->assertFalse($cache->{$method}('key', ...$arguments));
    }

    public static function failedWrites(): array
    {
        return [
            'put' => ['put', ['value', 60], 'put', ['value', 60]],
            'forever' => ['forever', ['value'], 'forever', ['value']],
            'add' => ['add', ['value', 60], 'add', ['value', 60]],
            'increment' => ['increment', [2], 'increment', [2]],
            'decrement' => ['decrement', [2], 'decrement', [2]],
            'touch' => ['touch', [60], 'touch', [60]],
        ];
    }

    public function testFlushReadsThePhpRedisPrefixFromTheClient()
    {
        $client = new class
        {
            public array $evals = [];

            public function _prefix($key)
            {
                return 'connection:'.$key;
            }

            public function zscan($key, &$cursor, $pattern, $count)
            {
                if ($cursor === 0) {
                    return false;
                }

                $cursor = 0;

                return ['entry' => 1];
            }

            public function eval($script, $arguments, $numberOfKeys)
            {
                $this->evals[] = [$arguments, $numberOfKeys];
            }
        };

        $factory = $this->createStub(Factory::class);
        $factory->method('connection')->willReturn(new PhpRedisConnection($client));
        $cache = (new RedisStore($factory, 'prefix:'))->tags(['store']);

        $this->assertTrue($cache->flush());
        $this->assertSame([
            [['prefix:entry', 'connection:prefix:', 'connection:prefix:tag:store:entries'], 1],
        ], $client->evals);
    }

    private function getCache(): array
    {
        $store = Double::for(RedisStore::class);
        $tags = Double::for(RedisTagSet::class);
        $tags->allows('getNamespace')->returns('namespace');
        $tags->allows('getNames')->returns([]);

        return [
            new RedisTaggedCache($store, $tags),
            $store,
            $tags,
            sha1('namespace').':key',
        ];
    }
}
