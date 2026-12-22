<?php

namespace Illuminate\View\Compilers\Concerns;

trait CompilesClasses
{
    /**
     * Compile the conditional class statement into valid PHP.
     *
     * @param  string|null  $expression
     * @return string
     */
    protected function compileClass($expression)
    {
        $expression ??= '([])';

        return "class=\"<?php echo e(\Illuminate\Support\Arr::toCssClasses{$expression}, false); ?>\"";
    }
}
