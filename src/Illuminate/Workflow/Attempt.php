<?php

namespace Illuminate\Workflow;

class Attempt
{
    /**
     * Create a new step attempt metadata instance.
     */
    public function __construct(
        public string $key,
        public string $step,
        public int $number,
    ) {
    }
}
