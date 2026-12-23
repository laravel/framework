<?php

namespace Illuminate\Cache\Events;

class WritingManyKeys extends CacheEvent
{
    /**
     * The keys that are being written.
     *
     * @var mixed
     */
    public $keys;

    /**
     * Create a new event instance.
     *
     * @param  string|null  $storeName
     * @param  array  $keys
     * @param  array  $values  The value that is being written.
     * @param  int|null  $seconds  The number of seconds the keys should be valid.
     * @param  array  $tags
     */
    public function __construct(
        $storeName,
        $keys,
        public $values,
        public $seconds = null,
        $tags = [],
    ) {
        parent::__construct($storeName, $keys[0], $tags);

        $this->keys = $keys;
    }
}
