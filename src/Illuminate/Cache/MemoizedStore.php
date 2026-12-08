<?php

namespace Illuminate\Cache;

use BadMethodCallException;
use Illuminate\Contracts\Cache\CanFlushLocks;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\InteractsWithTime;

class MemoizedStore implements CanFlushLocks, LockProvider, Store
{
    use InteractsWithTime;

    /**
     * The memoized cache values.
     *
     * @var array<string, mixed>
     */
    protected $cache = [];

    /**
     * The expiration timestamps for memoized cache values.
     *
     * @var array<string, float>
     */
    protected $expirations = [];

    /**
     * The memoized tagged cache instances.
     *
     * @var array<string, \Illuminate\Cache\MemoizedTaggedCache>
     */
    protected $taggedCaches = [];

    /**
     * Create a new memoized cache instance.
     *
     * @param  string  $name
     * @param  \Illuminate\Cache\Repository  $repository
     * @param  \DateTimeInterface|\DateInterval|int|null  $ttl
     */
    public function __construct(
        protected $name,
        protected $repository,
        protected $ttl = null,
    ) {
        //
    }

    /**
     * Retrieve an item from the cache by key.
     *
     * @param  string  $key
     * @return mixed
     */
    public function get($key)
    {
        $prefixedKey = $this->prefix($key);

        if ($this->isMemoized($prefixedKey)) {
            return $this->cache[$prefixedKey];
        }

        return $this->memoize($prefixedKey, $this->repository->get($key));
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
        [$memoized, $retrieved, $missing] = [[], [], []];

        foreach ($keys as $key) {
            $prefixedKey = $this->prefix($key);

            if ($this->isMemoized($prefixedKey)) {
                $memoized[$key] = $this->cache[$prefixedKey];
            } else {
                $missing[] = $key;
            }
        }

        if ($missing !== []) {
            $retrieved = tap($this->repository->many($missing), function ($values) {
                foreach ($values as $key => $value) {
                    $this->memoize($this->prefix($key), $value);
                }
            });
        }

        $result = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $memoized)) {
                $result[$key] = $memoized[$key];
            } else {
                $result[$key] = $retrieved[$key];
            }
        }

        return $result;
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
        $prefixedKey = $this->prefix($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->repository->put($key, $value, $seconds);
    }

    /**
     * Store multiple items in the cache for a given number of seconds.
     *
     * @param  int  $seconds
     * @return bool
     */
    public function putMany(array $values, $seconds)
    {
        foreach ($values as $key => $value) {
            $prefixedKey = $this->prefix($key);

            unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);
        }

        return $this->repository->putMany($values, $seconds);
    }

    /**
     * Increment the value of an item in the cache.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return int|bool
     */
    public function increment($key, $value = 1)
    {
        $prefixedKey = $this->prefix($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->repository->increment($key, $value);
    }

    /**
     * Decrement the value of an item in the cache.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return int|bool
     */
    public function decrement($key, $value = 1)
    {
        $prefixedKey = $this->prefix($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->repository->decrement($key, $value);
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
        $prefixedKey = $this->prefix($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->repository->forever($key, $value);
    }

    /**
     * Get a lock instance.
     *
     * @param  string  $name
     * @param  int  $seconds
     * @param  string|null  $owner
     * @return \Illuminate\Contracts\Cache\Lock
     *
     * @throws \BadMethodCallException
     */
    public function lock($name, $seconds = 0, $owner = null)
    {
        if (! $this->repository->getStore() instanceof LockProvider) {
            throw new BadMethodCallException('This cache store does not support locks.');
        }

        return $this->repository->getStore()->lock(...func_get_args());
    }

    /**
     * Restore a lock instance using the owner identifier.
     *
     * @param  string  $name
     * @param  string  $owner
     * @return \Illuminate\Contracts\Cache\Lock
     *
     * @throws \BadMethodCallException
     */
    public function restoreLock($name, $owner)
    {
        if (! $this->repository->getStore() instanceof LockProvider) {
            throw new BadMethodCallException('This cache store does not support locks.');
        }

        return $this->repository->getStore()->restoreLock(...func_get_args());
    }

    /**
     * Flush all locks managed by the store.
     *
     * @throws \BadMethodCallException
     */
    public function flushLocks(): bool
    {
        $store = $this->repository->getStore();

        if (! $store instanceof CanFlushLocks) {
            throw new BadMethodCallException('This cache store does not support flushing locks.');
        }

        return $store->flushLocks();
    }

    /**
     * Determine if the lock store is separate from the cache store.
     */
    public function hasSeparateLockStore(): bool
    {
        $store = $this->repository->getStore();

        return $store instanceof CanFlushLocks && $store->hasSeparateLockStore();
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
        $prefixedKey = $this->prefix($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->repository->touch($key, $seconds);
    }

    /**
     * Begin executing a new tags operation.
     *
     * @param  array|mixed  $names
     * @return \Illuminate\Cache\TaggedCache
     *
     * @throws \BadMethodCallException
     */
    public function tags($names)
    {
        $names = is_array($names) ? $names : func_get_args();

        $key = serialize($names);

        if (isset($this->taggedCaches[$key])) {
            return $this->taggedCaches[$key];
        }

        return $this->taggedCaches[$key] = new MemoizedTaggedCache(
            $this->repository->tags($names), $this
        );
    }

    /**
     * Remove an item from the cache.
     *
     * @param  string  $key
     * @return bool
     */
    public function forget($key)
    {
        $prefixedKey = $this->prefix($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->repository->forget($key);
    }

    /**
     * Remove all items from the cache.
     *
     * @return bool
     */
    public function flush()
    {
        $this->cache = [];
        $this->expirations = [];

        $result = $this->repository->flush();

        $this->flushTagged();

        return $result;
    }

    /**
     * Remove all memoized items from the tagged caches.
     *
     * @return void
     */
    public function flushTagged()
    {
        foreach ($this->taggedCaches as $taggedCache) {
            $taggedCache->flushMemoized();
        }
    }

    /**
     * Get the TTL for memoized items.
     *
     * @return \DateTimeInterface|\DateInterval|int|null
     */
    public function getTtl()
    {
        return $this->ttl;
    }

    /**
     * Get the cache key prefix.
     *
     * @return string
     */
    public function getPrefix()
    {
        return $this->repository->getPrefix();
    }

    /**
     * Determine if the given prefixed key is memoized and not expired.
     *
     * @param  string  $prefixedKey
     * @return bool
     */
    protected function isMemoized($prefixedKey): bool
    {
        if (! array_key_exists($prefixedKey, $this->cache)) {
            return false;
        }

        if (isset($this->expirations[$prefixedKey]) && $this->currentTimeInSeconds() >= $this->expirations[$prefixedKey]) {
            unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

            return false;
        }

        return true;
    }

    /**
     * Memoize the given value for the prefixed key.
     *
     * @param  string  $prefixedKey
     * @param  mixed  $value
     * @return mixed
     */
    protected function memoize($prefixedKey, $value)
    {
        $seconds = $this->resolveTtl();

        if (! is_null($seconds)) {
            if ($seconds <= 0) {
                unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

                return $value;
            }

            $this->expirations[$prefixedKey] = $this->currentTimeInSeconds() + $seconds;
        }

        return $this->cache[$prefixedKey] = $value;
    }

    /**
     * Resolve the TTL into seconds.
     *
     * @return int|null
     */
    protected function resolveTtl(): ?int
    {
        return is_null($this->ttl) ? null : $this->secondsUntil($this->ttl);
    }

    /**
     * Get the current UNIX timestamp with millisecond precision.
     *
     * @return float
     */
    protected function currentTimeInSeconds(): float
    {
        return Carbon::now()->getPreciseTimestamp(3) / 1000;
    }

    /**
     * Prefix the given key.
     *
     * @param  string  $key
     * @return string
     */
    protected function prefix($key)
    {
        return $this->getPrefix().$key;
    }
}
