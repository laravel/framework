<?php

namespace Illuminate\Workflow\Exceptions;

use DateTimeInterface;
use RuntimeException;

/**
 * Internal signal that an advance should end because the run is waiting.
 *
 * This exception is not part of the public API; applications should not catch it.
 */
class WorkflowSuspended extends RuntimeException
{
    /**
     * Create a new suspension signal.
     */
    public function __construct(public ?DateTimeInterface $wakeAt = null)
    {
        parent::__construct('Workflow run suspended.');
    }
}
