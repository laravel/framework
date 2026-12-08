<?php

namespace Illuminate\Cache\Events;

class CacheLocksFlushFailed
{
    /**
     * Create a new event instance.
     */
    public function __construct(public ?string $storeName)
    {
    }
}
