<?php

namespace Illuminate\Database\Eloquent\Attributes;

use Attribute;

use function is_array;

#[Attribute(Attribute::TARGET_CLASS)]
class Touches
{
    /**
     * @var array<int, string>
     */
    public array $relations;

    /**
     * Create a new attribute instance.
     *
     * @param  array<int, string>|string  ...$relations
     */
    public function __construct(array|string ...$relations)
    {
        $this->relations = is_array($relations[0]) ? $relations[0] : $relations;
    }
}
