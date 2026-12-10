<?php

namespace Illuminate\Container\Attributes;

use Attribute;
use Closure;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class BindWhen
{
    /**
     * Create a new attribute instance.
     *
     * @param  class-string  $concrete  The concrete class to bind to.
     * @param  \Closure(\Illuminate\Contracts\Container\Container): bool  $condition  The condition that determines if the binding should apply.
     */
    public function __construct(
        public string $concrete,
        public Closure $condition,
    ) {
    }
}
