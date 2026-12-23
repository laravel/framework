<?php

namespace Illuminate\Database\Eloquent\Attributes;

use Attribute;

use function is_array;

#[Attribute(Attribute::TARGET_CLASS)]
class Refreshes
{
    /**
     * @var array<int, string>
     */
    public array $columns;

    /**
     * Create a new attribute instance.
     *
     * @param  array<int, string>|string  ...$columns
     */
    public function __construct(array|string ...$columns)
    {
        $this->columns = is_array($columns[0]) ? $columns[0] : $columns;
    }
}
