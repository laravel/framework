<?php

namespace Illuminate\Foundation\Testing\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class Seeder
{
    /**
     * Create a new attribute instance.
     */
    public function __construct(public string $class)
    {
        //
    }
}
