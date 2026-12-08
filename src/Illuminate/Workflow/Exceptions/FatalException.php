<?php

namespace Illuminate\Workflow\Exceptions;

use Throwable;

class FatalException extends WorkflowException
{
    /**
     * Create a new fatal step failure that should not be retried.
     */
    public function __construct(Throwable $previous)
    {
        parent::__construct($previous->getMessage(), (int) $previous->getCode(), $previous);
    }
}
