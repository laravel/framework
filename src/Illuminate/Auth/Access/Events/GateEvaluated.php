<?php

namespace Illuminate\Auth\Access\Events;

class GateEvaluated
{
    /**
     * Create a new event instance.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable|null  $user  The authenticatable model.
     * @param  string  $ability  The ability being evaluated.
     * @param  bool|null  $result  The result of the evaluation.
     * @param  array  $arguments  The arguments given during evaluation.
     */
    public function __construct(
        public $user,
        public $ability,
        public $result,
        public $arguments,
    ) {
    }
}
