<?php

namespace Illuminate\Workflow\Events;

class RunCompleted
{
    /**
     * Create a new event instance.
     */
    public function __construct(
        public string $runId,
        public string $workflow,
    ) {
    }
}
