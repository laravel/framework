<?php

namespace Illuminate\Foundation\Http\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class ErrorBag
{
    /**
     * Create a new attribute instance.
     */
    public function __construct(public string $name)
    {
        //
    }
}
