<?php

namespace Illuminate\Workflow\Exceptions;

class StepFailedException extends WorkflowException
{
    /**
     * Create a new permanent step failure.
     */
    public function __construct(public string $step, string $error)
    {
        parent::__construct("The step [{$step}] failed: {$error}");
    }
}
