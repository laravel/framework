<?php

namespace Illuminate\Cache\Events;

class CacheLocksFlushFailed
{
    /**
     * Create a new event instance.
     *
     * @param  string|null  $storeName  The name of the cache store.
     */
    public function __construct(public ?string $storeName)
    {
    }
}
