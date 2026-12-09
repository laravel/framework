<?php

namespace Illuminate\Workflow\Exceptions;

use Throwable;

/**
 * @internal
 */
class FailStepException extends WorkflowException
{
    /**
     * Create a new permanent step failure signal.
     */
    public function __construct(Throwable $previous)
    {
        parent::__construct($previous->getMessage(), (int) $previous->getCode(), $previous);
    }
}
