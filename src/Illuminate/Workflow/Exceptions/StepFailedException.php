<?php

namespace Illuminate\Workflow\Exceptions;

use Throwable;

class StepFailedException extends WorkflowException
{
    /**
     * Create a new step failure exception.
     */
    public function __construct(
        public string $runId,
        public string $workflow,
        public string $step,
        public string $error,
        ?Throwable $previous = null,
    ) {
        parent::__construct("Step [{$step}] of workflow [{$workflow}] failed: {$error}", previous: $previous);
    }
}
