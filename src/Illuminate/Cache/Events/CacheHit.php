<?php

namespace Illuminate\Cache\Events;

class CacheHit extends CacheEvent
{
    /**
     * Create a new event instance.
     *
     * @param  string|null  $storeName
     * @param  string  $key
     * @param  mixed  $value  The value that was retrieved.
     */
    public function __construct(
        $storeName,
        $key,
        public $value,
        array $tags = [],
    ) {
        parent::__construct($storeName, $key, $tags);
    }
}
