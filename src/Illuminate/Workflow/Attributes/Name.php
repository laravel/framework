<?php

namespace Illuminate\Workflow\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class Name
{
    /**
     * Create a new attribute instance.
     *
     * @param  string  $name  The stable name stored with each run of the workflow.
     */
    public function __construct(public string $name)
    {
        //
    }
}
