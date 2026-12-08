<?php

namespace Illuminate\Workflow;

class WorkflowOptions
{
    /**
     * Create a new workflow options instance.
     */
    public function __construct(
        public ?string $queue = null,
    ) {
    }
}
