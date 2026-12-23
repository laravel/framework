<?php

namespace Illuminate\Validation\Rules;

use Illuminate\Contracts\Support\Arrayable;
use Stringable;

use function func_get_args;
use function Illuminate\Support\enum_value;
use function is_array;

class DoesntContain implements Stringable
{
    /**
     * The values that should not be contained in the attribute.
     *
     * @var array
     */
    protected $values;

    /**
     * Create a new doesntContain rule instance.
     *
     * @param  \Illuminate\Contracts\Support\Arrayable|\UnitEnum|array|string  $values
     */
    public function __construct($values)
    {
        if ($values instanceof Arrayable) {
            $values = $values->toArray();
        }

        $this->values = is_array($values) ? $values : func_get_args();
    }

    /**
     * Convert the rule to a validation string.
     *
     * @return string
     */
    public function __toString()
    {
        $values = array_map(function ($value): string {
            $value = enum_value($value);

            return '"'.str_replace('"', '""', (string) $value).'"';
        }, $this->values);

        return 'doesnt_contain:'.implode(',', $values);
    }
}
