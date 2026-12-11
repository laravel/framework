<?php

namespace Illuminate\Workflow\Exceptions;

use DateTimeInterface;
use RuntimeException;

/**
 * Signals that the current advance should end because the run is waiting.
 *
 * Workflow code that catches this exception should rethrow it. Once thrown, every
 * further step, sleep, or wait in the same advance rethrows it, and the advance
 * ends as suspended even if the workflow swallows it.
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
