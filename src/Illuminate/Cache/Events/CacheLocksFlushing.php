<?php

namespace Illuminate\Cache\Events;

class CacheLocksFlushing
{
    /**
     * Create a new event instance.
     */
    public function __construct(public ?string $storeName)
    {
    }
}
