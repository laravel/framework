<?php

namespace Illuminate\Cache;

use Illuminate\Support\Carbon;
use Illuminate\Support\InteractsWithTime;

use function Illuminate\Support\enum_value;

class MemoizedTaggedCache extends TaggedCache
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
     * The tagged cache instance.
     *
     * @var \Illuminate\Cache\TaggedCache
     */
    protected TaggedCache $taggedCache;

    /**
     * The memoized store instance.
     *
     * @var \Illuminate\Cache\MemoizedStore
     */
    protected MemoizedStore $memoizedStore;

    /**
     * Create a new memoized tagged cache.
     */
    public function __construct(TaggedCache $taggedCache, MemoizedStore $memoizedStore)
    {
        $this->taggedCache = $taggedCache;
        $this->memoizedStore = $memoizedStore;

        parent::__construct($taggedCache->getStore(), $taggedCache->getTags());

        $this->config = ['store' => $taggedCache->getName()];
        $this->default = $taggedCache->getDefaultCacheTime();

        if (! is_null($taggedCache->getEventDispatcher())) {
            $this->setEventDispatcher($taggedCache->getEventDispatcher());
        }
    }

    /**
     * Retrieve an item from the cache by key.
     *
     * @param  \UnitEnum|array|string  $key
     * @param  mixed  $default
     */
    public function get($key, $default = null): mixed
    {
        if (is_array($key)) {
            return $this->many($key);
        }

        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        $value = $this->isMemoized($prefixedKey)
            ? $this->cache[$prefixedKey]
            : $this->memoize($prefixedKey, $this->taggedCache->get($key));

        return is_null($value)
            ? value($default)
            : $value;
    }

    /**
     * Retrieve multiple items from the cache by key.
     *
     * @return array
     */
    public function many(array $defaults)
    {
        $keys = [];
        $memoized = [];
        $missing = [];

        foreach ($defaults as $key => $value) {
            $key = array_is_list($defaults)
                ? enum_value($value)
                : enum_value($key);

            $keys[$key] = array_is_list($defaults) ? null : $value;

            $prefixedKey = $this->itemKey($key);

            if ($this->isMemoized($prefixedKey)) {
                $memoized[$key] = $this->cache[$prefixedKey];
            } else {
                $missing[] = $key;
            }
        }

        if (! empty($missing)) {
            $retrieved = $this->taggedCache->many($missing);

            foreach ($retrieved as $key => $value) {
                $this->memoize($this->itemKey($key), $value);
            }

            $memoized += $retrieved;
        }

        $result = [];

        foreach ($keys as $key => $default) {
            $result[$key] = array_key_exists($key, $memoized) && ! is_null($memoized[$key])
                ? $memoized[$key]
                : value($default);
        }

        return $result;
    }

    /**
     * Store an item in the cache for a given number of seconds.
     *
     * @param  \UnitEnum|array|string  $key
     * @param  mixed  $value
     * @param  \DateTimeInterface|\DateInterval|int|null  $ttl
     * @return bool
     */
    public function put($key, $value, $ttl = null)
    {
        if (is_array($key)) {
            return $this->putMany($key, $value);
        }

        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->put($key, $value, $ttl);
    }

    /**
     * Store multiple items in the cache for a given number of seconds.
     *
     * @param  \DateTimeInterface|\DateInterval|int|null  $ttl
     * @return bool
     */
    public function putMany(array $values, $ttl = null)
    {
        foreach ($values as $key => $value) {
            $prefixedKey = $this->itemKey($key);

            unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);
        }

        return $this->taggedCache->putMany($values, $ttl);
    }

    /**
     * Store an item in the cache if the key does not exist.
     *
     * @param  \UnitEnum|string  $key
     * @param  mixed  $value
     * @param  \DateTimeInterface|\DateInterval|int|null  $ttl
     * @return bool
     */
    public function add($key, $value, $ttl = null)
    {
        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->add($key, $value, $ttl);
    }

    /**
     * Increment the value of an item in the cache.
     *
     * @param  \UnitEnum|string  $key
     * @param  mixed  $value
     * @return int|bool
     */
    public function increment($key, $value = 1)
    {
        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->increment($key, $value);
    }

    /**
     * Decrement the value of an item in the cache.
     *
     * @param  \UnitEnum|string  $key
     * @param  mixed  $value
     * @return int|bool
     */
    public function decrement($key, $value = 1)
    {
        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->decrement($key, $value);
    }

    /**
     * Store an item in the cache indefinitely.
     *
     * @param  \UnitEnum|string  $key
     * @param  mixed  $value
     * @return bool
     */
    public function forever($key, $value)
    {
        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->forever($key, $value);
    }

    /**
     * Adjust the expiration time of a cached item.
     *
     * @param  \UnitEnum|string  $key
     * @param  \DateTimeInterface|\DateInterval|int  $ttl
     * @return bool
     */
    public function touch($key, $ttl)
    {
        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->touch($key, $ttl);
    }

    /**
     * Remove an item from the cache.
     *
     * @param  \UnitEnum|string  $key
     * @return bool
     */
    public function forget($key)
    {
        $key = enum_value($key);

        $prefixedKey = $this->itemKey($key);

        unset($this->cache[$prefixedKey], $this->expirations[$prefixedKey]);

        return $this->taggedCache->forget($key);
    }

    /**
     * Remove all items from the cache.
     *
     * @return bool
     */
    public function flush()
    {
        $this->memoizedStore->flushTagged();

        return $this->taggedCache->flush();
    }

    /**
     * Remove all items from the cache.
     */
    public function clear(): bool
    {
        return $this->memoizedStore->flush();
    }

    /**
     * Remove all memoized items from the cache.
     *
     * @return void
     */
    public function flushMemoized()
    {
        $this->cache = [];
        $this->expirations = [];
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
        $ttl = $this->memoizedStore->getTtl();
        $seconds = is_null($ttl) ? null : $this->secondsUntil($ttl);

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
     * Get the current UNIX timestamp with millisecond precision.
     *
     * @return float
     */
    protected function currentTimeInSeconds(): float
    {
        return Carbon::now()->getPreciseTimestamp(3) / 1000;
    }

    /**
     * {@inheritdoc}
     */
    protected function itemKey($key)
    {
        return $this->taggedItemKey($this->getPrefix().enum_value($key));
    }

    /**
     * Handle dynamic calls into macros or pass missing methods to the tagged cache.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        if (static::hasMacro($method)) {
            return $this->macroCall($method, $parameters);
        }

        return $this->taggedCache->$method(...$parameters);
    }
}
