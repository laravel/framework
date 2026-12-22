<?php

namespace Illuminate\View\Compilers\Concerns;

trait CompilesStyles
{
    /**
     * Compile the conditional style statement into valid PHP.
     *
     * @param  string|null  $expression
     * @return string
     */
    protected function compileStyle($expression)
    {
        $expression ??= '([])';

        return "style=\"<?php echo e(\Illuminate\Support\Arr::toCssStyles{$expression}, false); ?>\"";
    }
}
