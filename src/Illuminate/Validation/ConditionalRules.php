<?php

namespace Illuminate\Validation;

use Illuminate\Support\Fluent;

use function call_user_func;
use function is_callable;
use function is_string;

class ConditionalRules
{
    /**
     * Create a new conditional rules instance.
     *
     * @param  callable|bool  $condition  The boolean condition indicating if the rules should be added to the attribute.
     * @param  \Illuminate\Contracts\Validation\ValidationRule|\Illuminate\Contracts\Validation\InvokableRule|\Illuminate\Contracts\Validation\Rule|\Closure|array|string  $rules  The rules to be added to the attribute.
     * @param  \Illuminate\Contracts\Validation\ValidationRule|\Illuminate\Contracts\Validation\InvokableRule|\Illuminate\Contracts\Validation\Rule|\Closure|array|string  $defaultRules  The rules to be added to the attribute if the condition fails.
     */
    public function __construct(
        protected $condition,
        protected $rules,
        protected $defaultRules = [],
    ) {
    }

    /**
     * Determine if the conditional rules should be added.
     *
     * @return bool
     */
    public function passes(array $data = [])
    {
        return is_callable($this->condition)
            ? call_user_func($this->condition, new Fluent($data))
            : $this->condition;
    }

    /**
     * Get the rules.
     *
     * @return array
     */
    public function rules(array $data = [])
    {
        return is_string($this->rules)
            ? explode('|', $this->rules)
            : value($this->rules, new Fluent($data));
    }

    /**
     * Get the default rules.
     *
     * @return array
     */
    public function defaultRules(array $data = [])
    {
        return is_string($this->defaultRules)
            ? explode('|', $this->defaultRules)
            : value($this->defaultRules, new Fluent($data));
    }
}
