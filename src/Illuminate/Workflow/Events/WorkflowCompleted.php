<?php

namespace Illuminate\Workflow\Events;

class WorkflowCompleted
{
    /**
     * Create a new event instance.
     */
    public function __construct(
        public string $runId,
        public string $workflow,
        public mixed $output = null,
    ) {
    }
}
