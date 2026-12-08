<?php

namespace Illuminate\Cache\Events;

class CacheLocksFlushing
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
