<?php

namespace Illuminate\Cache\Events;

class KeyWriteFailed extends CacheEvent
{
    /**
     * Create a new event instance.
     *
     * @param  string|null  $storeName
     * @param  string  $key
     * @param  mixed  $value  The value that would have been written.
     * @param  int|null  $seconds  The number of seconds the key should have been valid.
     * @param  array  $tags
     */
    public function __construct(
        $storeName,
        $key,
        public $value,
        public $seconds = null,
        $tags = [],
    ) {
        parent::__construct($storeName, $key, $tags);
    }
}
