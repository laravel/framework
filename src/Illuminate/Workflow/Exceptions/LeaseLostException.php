<?php

namespace Illuminate\Workflow\Exceptions;

class LeaseLostException extends WorkflowException
{
    /**
     * Create a new lease lost exception.
     */
    public function __construct(string $message = 'Workflow advance lost its lease.')
    {
        parent::__construct($message);
    }
}
