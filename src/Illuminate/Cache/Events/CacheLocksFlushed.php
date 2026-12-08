<?php

namespace Illuminate\Cache\Events;

class CacheLocksFlushed
{
    /**
     * Create a new event instance.
     */
    public function __construct(public ?string $storeName)
    {
    }
}
