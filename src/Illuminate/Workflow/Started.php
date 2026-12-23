<?php

namespace Illuminate\Workflow;

class Started
{
    /**
     * Create a new start-once result.
     */
    public function __construct(
        public string $id,
        public StartOutcome $outcome,
    ) {
    }
}
