<?php

namespace Illuminate\Workflow\Exceptions;

class LeaseLostException extends WorkflowException
{
    /**
     * Create a new lease lost exception.
     */
    public function __construct(public string $runId)
    {
        parent::__construct("Workflow run [{$runId}] lost its lease to another worker.");
    }
}
