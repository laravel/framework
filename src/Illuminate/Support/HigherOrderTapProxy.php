<?php

namespace Illuminate\Support;

/**
 * @template TTarget
 */
class HigherOrderTapProxy
{
    /**
     * Create a new tap proxy instance.
     *
     * @param  TTarget  $target  The target being tapped.
     */
    public function __construct(public $target)
    {
    }

    /**
     * Dynamically pass method calls to the target.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return TTarget
     */
    public function __call($method, $parameters)
    {
        $this->target->{$method}(...$parameters);

        return $this->target;
    }
}
