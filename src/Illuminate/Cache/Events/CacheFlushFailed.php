<?php

namespace Illuminate\Cache\Events;

class CacheFlushFailed
{
    /**
     * The tags that were assigned to the key.
     *
     * @var array
     */
    public $tags;

    /**
     * Create a new event instance.
     *
     * @param  string|null  $storeName  The name of the cache store.
     */
    public function __construct(
        public $storeName,
        array $tags = [],
    ) {
        $this->tags = $tags;
    }

    /**
     * Set the tags for the cache event.
     *
     * @param  array  $tags
     * @return $this
     */
    public function setTags($tags)
    {
        $this->tags = $tags;

        return $this;
    }
}
