<?php

namespace Illuminate\Workflow\Events;

use Throwable;

class WorkflowFailed
{
    /**
     * Create a new event instance.
     */
    public function __construct(
        public string $runId,
        public string $workflow,
        public Throwable $exception,
    ) {
    }
}
