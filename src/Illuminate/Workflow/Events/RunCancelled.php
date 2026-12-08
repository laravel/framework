<?php

namespace Illuminate\Workflow\Events;

class RunCancelled
{
    /**
     * Create a new event instance.
     */
    public function __construct(
        public string $runId,
        public string $workflow,
        public string $reason,
    ) {
    }
}
