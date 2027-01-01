<?php

namespace Illuminate\Workflow\Exceptions;

class StepTimedOutException extends WorkflowException
{
    /**
     * Create a new step timeout exception.
     */
    public function __construct(
        public string $step,
        public int $timeout,
    ) {
        parent::__construct("Step [{$step}] exceeded its timeout of {$timeout} seconds.");
    }
}
