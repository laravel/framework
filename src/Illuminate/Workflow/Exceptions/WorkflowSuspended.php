<?php

namespace Illuminate\Workflow\Exceptions;

use DateTimeInterface;
use RuntimeException;

/**
 * Signals that the current advance should end because the run is waiting.
 *
 * Workflow code must not catch this exception.
 *
 * @internal
 */
class WorkflowSuspended extends RuntimeException
{
    /**
     * Create a new suspension signal.
     */
    public function __construct(public ?DateTimeInterface $wakeAt = null)
    {
        parent::__construct('The workflow run was suspended.');
    }
}
