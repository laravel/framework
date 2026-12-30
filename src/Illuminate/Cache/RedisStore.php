<?php

namespace Illuminate\Cache;

use Illuminate\Contracts\Cache\CanFlushLocks;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Redis\Factory as Redis;
use Illuminate\Redis\Connections\PhpRedisClusterConnection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Redis\Connections\PredisClusterConnection;
use Illuminate\Redis\Connections\PredisConnection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Predis\Response\ErrorInterface;
use RuntimeException;

use function count;
use function defined;
use function func_get_args;
use function is_array;
use function is_null;

class RedisStore extends TaggableStore implements CanFlushLocks, LockProvider
{
    use RetrievesMultipleKeys {
        many as private manyAlias;
        putMany as private putManyAlias;
    }

    /**
     * The Redis factory implementation.
     *
     * @var \Illuminate\Contracts\Redis\Factory
     */
    protected $redis;

    /**
     * A string that should be prepended to keys.
     *
     * @var string
     */
    protected $prefix;

    /**
     * The Redis connection instance that should be used to manage locks.
     *
     * @var string
     */
    protected $connection;

    /**
     * The name of the connection that should be used for locks.
     *
     * @var string|null
     */
    protected $lockConnection;

    /**
     * Create a new Redis store.
     *
     * @param  string  $prefix
     * @param  string  $connection
     * @param  array|bool|null  $serializableClasses  The classes that should be allowed during unserialization.
     */
    public function __construct(
        Redis $redis,
        $prefix = '',
        $connection = 'default',
        protected $serializableClasses = null,
    ) {
        $this->redis = $redis;
        $this->setPrefix($prefix);
        $this->setConnection($connection);
    }

    /**
     * Retrieve an item from the cache by key.
     *
     * @param  string  $key
     * @return mixed
     */
    public function get($key)
    {
        $connection = $this->connection();

        $value = $connection->get($this->prefix.$key);

        return ! is_null($value) ? $this->connectionAwareUnserialize($value, $connection) : null;
    }

    /**
     * Retrieve multiple items from the cache by key.
     *
     * Items not found in the cache will have a null value.
     *
     * @return array
     */
    public function many(array $keys)
    {
        if ($keys === []) {
            return [];
        }

        $results = [];

        $connection = $this->connection();

        // PredisClusterConnection does not support reading multiple values if the keys hash differently...
        if ($connection instanceof PredisClusterConnection) {
            return $this->manyAlias($keys);
        }

        $values = $connection->mget(array_map(function ($key): string {
            return $this->prefix.$key;
        }, $keys));

        foreach ($values as $index => $value) {
            $results[$keys[$index]] = ! is_null($value) ? $this->connectionAwareUnserialize($value, $connection) : null;
        }

        return $results;
    }

    /**
     * Retrieve multiple items using a pipeline of individual reads.
     *
     * @return array
     *
     * @internal
     */
    public function manyViaPipeline(array $keys)
    {
        if (count($keys) < 2) {
            return $keys === [] ? [] : $this->manyAlias($keys);
        }

        $connection = $this->connection();

        if ($connection->isCluster() ||
            ! ($connection instanceof PhpRedisConnection || $connection instanceof PredisConnection)) {
            return $this->manyAlias($keys);
        }

        // A single endpoint can enforce cluster slots even when the client is not cluster-aware...
        $prefixedKeys = array_map(fn ($key): string => $this->prefix.$key, $keys);

        $values = $connection instanceof PhpRedisConnection
            ? $connection->getManyViaPipeline($prefixedKeys)
            : $connection->pipeline(function ($pipeline) use ($prefixedKeys): void {
                foreach ($prefixedKeys as $key) {
                    $pipeline->get($key);
                }
            });

        if ($values === false) {
            return $this->manyAlias($keys);
        }

        $results = [];

        foreach ($values as $index => $value) {
            $results[$keys[$index]] = is_null($value) || $value === false
                ? null
                : $this->connectionAwareUnserialize($value, $connection);
        }

        return $results;
    }

    /**
     * Store an item in the cache for a given number of seconds.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @param  int  $seconds
     * @return bool
     */
    public function put($key, $value, $seconds)
    {
        $connection = $this->connection();

        return (bool) $connection->setex(
            $this->prefix.$key, (int) max(1, $seconds), $this->connectionAwareSerialize($value, $connection)
        );
    }

    /**
     * Store multiple items in the cache for a given number of seconds.
     *
     * @param  int  $seconds
     * @return bool
     */
    public function putMany(array $values, $seconds)
    {
        $connection = $this->connection();

        // Cluster connections do not support writing multiple values if the keys hash differently...
        if ($connection instanceof PhpRedisClusterConnection ||
            $connection instanceof PredisClusterConnection) {
            return $this->putManyAlias($values, $seconds);
        }

        $serializedValues = [];

        foreach ($values as $key => $value) {
            $serializedValues[$this->prefix.$key] = $this->connectionAwareSerialize($value, $connection);
        }

        if ($connection instanceof PhpRedisConnection || $connection instanceof PredisConnection) {
            return $this->putManyViaPipeline($connection, $serializedValues, $seconds);
        }

        $connection->multi();

        $manyResult = null;

        foreach ($serializedValues as $key => $value) {
            $result = (bool) $connection->setex(
                $key, (int) max(1, $seconds), $value
            );

            $manyResult = is_null($manyResult) ? $result : $result && $manyResult;
        }

        $connection->exec();

        return $manyResult ?: false;
    }

    /**
     * Send the MULTI, SETEX and EXEC commands of a write transaction in a single pipeline.
     *
     * @param  \Illuminate\Redis\Connections\PhpRedisConnection|\Illuminate\Redis\Connections\PredisConnection  $connection
     * @param  int  $seconds
     * @return bool
     */
    protected function putManyViaPipeline($connection, array $serializedValues, $seconds)
    {
        $results = $connection->idempotentPipeline(function ($pipeline) use ($serializedValues, $seconds): void {
            foreach ($serializedValues as $key => $value) {
                $pipeline->setex($key, (int) max(1, $seconds), $value);
            }
        }, atomic: true);

        if (! is_array($results) || $results === []) {
            return false;
        }

        foreach ($results as $result) {
            // Predis returns errors inside a transaction instead of throwing them...
            if (! $result || $result instanceof ErrorInterface) {
                return false;
            }
        }

        return true;
    }

    /**
     * Store multiple items in the cache indefinitely using a pipeline of individual writes.
     *
     * @return array<array-key, bool>
     *
     * @internal
     */
    public function foreverMany(array $values)
    {
        $connection = $this->connection();

        if (count($values) < 2 || $connection->isCluster() ||
            ! ($connection instanceof PhpRedisConnection || $connection instanceof PredisConnection)) {
            $results = [];

            foreach ($values as $key => $value) {
                $results[$key] = $this->forever($key, $value);
            }

            return $results;
        }

        // A single endpoint can enforce cluster slots even when the client is not cluster-aware...
        $results = $connection->idempotentPipeline(function ($pipeline) use ($values, $connection): void {
            foreach ($values as $key => $value) {
                $pipeline->set($this->prefix.$key, $this->connectionAwareSerialize($value, $connection));
            }
        });

        return array_combine(array_keys($values), array_map(fn ($result): bool => (bool) $result, $results));
    }

    /**
     * Store an item in the cache if the key doesn't exist.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @param  int  $seconds
     * @return bool
     */
    public function add($key, $value, $seconds)
    {
        $connection = $this->connection();

        return (bool) $connection->eval(
            LuaScripts::add(), 1, $this->prefix.$key, $this->pack($value, $connection), (int) max(1, $seconds)
        );
    }

    /**
     * Increment the value of an item in the cache.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return int
     */
    public function increment($key, $value = 1)
    {
        return $this->connection()->incrby($this->prefix.$key, $value);
    }

    /**
     * Decrement the value of an item in the cache.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return int
     */
    public function decrement($key, $value = 1)
    {
        return $this->connection()->decrby($this->prefix.$key, $value);
    }

    /**
     * Store an item in the cache indefinitely.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return bool
     */
    public function forever($key, $value)
    {
        $connection = $this->connection();

        return (bool) $connection->set($this->prefix.$key, $this->connectionAwareSerialize($value, $connection));
    }

    /**
     * Get a lock instance.
     *
     * @param  string  $name
     * @param  int  $seconds
     * @param  string|null  $owner
     * @return \Illuminate\Contracts\Cache\Lock
     */
    public function lock($name, $seconds = 0, $owner = null)
    {
        $lockName = $this->prefix.$name;

        $lockConnection = $this->lockConnection();

        if ($lockConnection instanceof PhpRedisConnection) {
            return new PhpRedisLock($lockConnection, $lockName, $seconds, $owner);
        }

        return new RedisLock($lockConnection, $lockName, $seconds, $owner);
    }

    /**
     * Restore a lock instance using the owner identifier.
     *
     * @param  string  $name
     * @param  string  $owner
     * @return \Illuminate\Contracts\Cache\Lock
     */
    public function restoreLock($name, $owner)
    {
        return $this->lock($name, 0, $owner);
    }

    /**
     * Adjust the expiration time of a cached item.
     *
     * @param  string  $key
     * @param  int  $seconds
     * @return bool
     */
    public function touch($key, $seconds)
    {
        return (bool) $this->connection()->expire($this->getPrefix().$key, (int) max(1, $seconds));
    }

    /**
     * Remove an item from the cache.
     *
     * @param  string  $key
     * @return bool
     */
    public function forget($key)
    {
        return (bool) $this->connection()->del($this->prefix.$key);
    }

    /**
     * Remove multiple items from the cache using a pipeline of individual deletes.
     *
     * @return list<bool>
     *
     * @internal
     */
    public function forgetManyKeys(array $keys)
    {
        $keys = array_values($keys);

        $connection = $this->connection();

        if (count($keys) < 2 || $connection->isCluster() ||
            ! ($connection instanceof PhpRedisConnection || $connection instanceof PredisConnection)) {
            return array_map($this->forget(...), $keys);
        }

        // A single endpoint can enforce cluster slots even when the client is not cluster-aware...
        $results = $connection->idempotentPipeline(function ($pipeline) use ($keys): void {
            foreach ($keys as $key) {
                $pipeline->del($this->prefix.$key);
            }
        });

        return array_map(fn ($result): bool => (bool) $result, $results);
    }

    /**
     * Remove all items from the cache.
     *
     * @return bool
     */
    public function flush()
    {
        $this->connection()->flushdb();

        return true;
    }

    /**
     * Remove all locks from the store.
     *
     * @throws \RuntimeException
     */
    public function flushLocks(): bool
    {
        if (! $this->hasSeparateLockStore()) {
            throw new RuntimeException('Flushing locks is only supported when the lock store is separate from the cache store.');
        }

        $connection = $this->lockConnection();

        // The lock connection may also hold other data, such as queued jobs...
        $this->scanKeys($connection, '*')->chunk(1000)->each(function ($keys) use ($connection): void {
            $connection->isCluster()
                ? $keys->each(fn ($key) => $connection->del($key))
                : $connection->del(...$keys->values()->all());
        });

        return true;
    }

    /**
     * Remove all expired tag set entries.
     *
     * @return void
     */
    public function flushStaleTags()
    {
        foreach ($this->currentTags()->chunk(1000) as $tags) {
            $this->tags($tags->all())->flushStale();
        }
    }

    /**
     * Begin executing a new tags operation.
     *
     * @param  mixed  $names
     * @return \Illuminate\Cache\RedisTaggedCache
     */
    public function tags($names)
    {
        return new RedisTaggedCache(
            $this, new RedisTagSet($this, is_array($names) ? $names : func_get_args())
        );
    }

    /**
     * Get a collection of all of the cache tags currently being used.
     *
     * @param  int  $chunkSize
     * @return \Illuminate\Support\LazyCollection
     */
    protected function currentTags($chunkSize = 1000)
    {
        return $this->scanKeys($this->connection(), 'tag:*:entries', $chunkSize)
            ->map(fn (string $tagKey) => Str::match('/^'.preg_quote($this->getPrefix(), '/').'tag:(.*):entries$/', $tagKey));
    }

    /**
     * Get a collection of the keys on the connection that have the cache prefix and match the pattern.
     *
     * @param  \Illuminate\Redis\Connections\Connection  $connection
     * @param  string  $pattern
     * @param  int  $chunkSize
     * @return \Illuminate\Support\LazyCollection<int, string>
     */
    protected function scanKeys($connection, $pattern, $chunkSize = 1000)
    {
        // Connections can have a global prefix...
        $connectionPrefix = match (true) {
            $connection instanceof PhpRedisConnection => $connection->_prefix(''),
            $connection instanceof PredisConnection => $connection->getOptions()->prefix ?: '',
            default => '',
        };

        $defaultCursorValue = match (true) {
            $connection instanceof PhpRedisConnection && version_compare(phpversion('redis'), '6.1.0', '>=') => null,
            default => '0',
        };

        // PhpRedis adds the connection prefix to the pattern itself when "SCAN_PREFIX" is enabled...
        $match = $connection instanceof PhpRedisConnection &&
            defined('Redis::SCAN_PREFIX') &&
            $connection->client()->getOption(\Redis::OPT_SCAN) === \Redis::SCAN_PREFIX
                ? $this->getPrefix().$pattern
                : $connectionPrefix.$this->getPrefix().$pattern;

        return (new LazyCollection(function () use ($connection, $pattern, $chunkSize, $match, $defaultCursorValue) {
            // Predis cannot "SCAN" a cluster, and "KEYS" adds the connection prefix to the pattern itself...
            if ($connection instanceof PredisClusterConnection) {
                yield from $connection->keys($this->getPrefix().$pattern);

                return;
            }

            $cursor = $defaultCursorValue;

            do {
                $scanResult = $connection->scan(
                    $cursor,
                    ['match' => $match, 'count' => $chunkSize]
                );

                if (! is_array($scanResult)) {
                    break;
                }

                [$cursor, $keysChunk] = $scanResult;

                if (! is_array($keysChunk)) {
                    break;
                }

                $keysChunk = array_unique($keysChunk);

                if ($keysChunk === []) {
                    continue;
                }

                foreach ($keysChunk as $key) {
                    yield $key;
                }
            } while (((string) $cursor) !== ((string) $defaultCursorValue));
        }))->map(fn (string $key) => Str::chopStart($key, $connectionPrefix));
    }

    /**
     * Get the Redis connection instance.
     *
     * @return \Illuminate\Redis\Connections\Connection
     */
    public function connection()
    {
        return $this->redis->connection($this->connection);
    }

    /**
     * Get the Redis connection instance that should be used to manage locks.
     *
     * @return \Illuminate\Redis\Connections\Connection
     */
    public function lockConnection()
    {
        return $this->redis->connection($this->lockConnection ?? $this->connection);
    }

    /**
     * Specify the name of the connection that should be used to store data.
     *
     * @param  string  $connection
     * @return void
     */
    public function setConnection($connection)
    {
        $this->connection = $connection;
    }

    /**
     * Specify the name of the connection that should be used to manage locks.
     *
     * @param  string  $connection
     * @return $this
     */
    public function setLockConnection($connection)
    {
        $this->lockConnection = $connection;

        return $this;
    }

    /**
     * Get the Redis database instance.
     *
     * @return \Illuminate\Contracts\Redis\Factory
     */
    public function getRedis()
    {
        return $this->redis;
    }

    /**
     * Get the cache key prefix.
     *
     * @return string
     */
    public function getPrefix()
    {
        return $this->prefix;
    }

    /**
     * Set the cache key prefix.
     *
     * @param  string  $prefix
     * @return void
     */
    public function setPrefix($prefix)
    {
        $this->prefix = $prefix;
    }

    /**
     * Prepare a value to be used with the Redis cache store when used by eval scripts.
     *
     * @param  mixed  $value
     * @param  \Illuminate\Redis\Connections\Connection  $connection
     * @return mixed
     */
    protected function pack($value, $connection)
    {
        if ($connection instanceof PhpRedisConnection) {
            if ($connection->serialized()) {
                return $connection->pack([$value])[0];
            }

            if ($connection->compressed()) {
                return $connection->pack([$this->serialize($value)])[0];
            }
        }

        return $this->serialize($value);
    }

    /**
     * Serialize the value.
     *
     * @param  mixed  $value
     * @return mixed
     */
    protected function serialize($value)
    {
        return $this->shouldBeStoredWithoutSerialization($value) ? $value : serialize($value);
    }

    /**
     * Determine if the given value should be stored as plain value.
     *
     * @param  mixed  $value
     */
    protected function shouldBeStoredWithoutSerialization($value): bool
    {
        return is_numeric($value) && is_finite($value);
    }

    /**
     * Unserialize the value.
     *
     * @param  mixed  $value
     * @return mixed
     */
    protected function unserialize($value)
    {
        if (is_numeric($value)) {
            return $value;
        }

        if ($this->serializableClasses !== null) {
            return unserialize($value, ['allowed_classes' => $this->serializableClasses]);
        }

        return unserialize($value);
    }

    /**
     * Handle connection specific considerations when a value needs to be serialized.
     *
     * @param  mixed  $value
     * @param  \Illuminate\Redis\Connections\Connection  $connection
     * @return mixed
     */
    protected function connectionAwareSerialize($value, $connection)
    {
        if ($connection instanceof PhpRedisConnection && $connection->serialized()) {
            return $value;
        }

        return $this->serialize($value);
    }

    /**
     * Handle connection specific considerations when a value needs to be unserialized.
     *
     * @param  mixed  $value
     * @param  \Illuminate\Redis\Connections\Connection  $connection
     * @return mixed
     */
    protected function connectionAwareUnserialize($value, $connection)
    {
        if ($connection instanceof PhpRedisConnection && $connection->serialized()) {
            return $value;
        }

        return $this->unserialize($value);
    }

    /**
     * Determine if the lock store is separate from the cache store.
     */
    public function hasSeparateLockStore(): bool
    {
        return $this->lockConnection !== $this->connection;
    }
}
