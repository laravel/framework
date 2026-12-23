<?php

namespace Illuminate\Support;

use function is_array;
use function is_string;

/**
 * @template TMethod of string
 * @template TValue
 * @template TCollection of \Illuminate\Support\Enumerable<array-key, TValue>
 *
 * @mixin TValue
 */
class HigherOrderCollectionProxy
{
    /**
     * The collection being operated on.
     *
     * @var TCollection
     */
    protected $collection;

    /**
     * Create a new proxy instance.
     *
     * @param  TCollection  $collection
     * @param  TMethod  $method  The method being proxied.
     */
    public function __construct(
        Enumerable $collection,
        protected $method,
    ) {
        $this->collection = $collection;
    }

    /**
     * Proxy accessing an attribute onto the collection items.
     *
     * @param  string  $key
     * @return mixed
     */
    public function __get($key)
    {
        return $this->collection->{$this->method}(function ($value) use ($key) {
            return is_array($value) ? $value[$key] : $value->{$key};
        });
    }

    /**
     * Proxy a method call onto the collection items.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        return $this->collection->{$this->method}(function ($value) use ($method, $parameters) {
            return is_string($value)
                ? $value::{$method}(...$parameters)
                : $value->{$method}(...$parameters);
        });
    }
}
