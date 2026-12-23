<?php

namespace Illuminate\Workflow\Exceptions;

use DateTimeInterface;

/**
 * @internal
 */
class ReleaseStepException extends WorkflowException
{
    /**
     * Create a new step release signal.
     */
    public function __construct(public string $step, public DateTimeInterface $availableAt)
    {
        parent::__construct("Step [{$step}] was released and has been attempted too many times.");
    }
}
