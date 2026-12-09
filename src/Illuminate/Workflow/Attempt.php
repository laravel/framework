<?php

namespace Illuminate\Workflow;

use DateInterval;
use DateTimeInterface;
use Illuminate\Workflow\Concerns\InteractsWithTime;
use Illuminate\Workflow\Exceptions\FailStepException;
use Illuminate\Workflow\Exceptions\ReleaseStepException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Throwable;

class Attempt
{
    use InteractsWithTime;

    /**
     * A key that is stable across every attempt of the step, for use as an idempotency key.
     */
    public readonly string $key;

    /**
     * Create a new step attempt instance.
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $step,
        public readonly int $number,
    ) {
        $this->key = "{$runId}:{$step}";
    }

    /**
     * Fail the step permanently without retrying it.
     *
     * @throws \Illuminate\Workflow\Exceptions\FailStepException
     */
    public function fail(Throwable|string $exception): never
    {
        throw new FailStepException(
            is_string($exception) ? new WorkflowException($exception) : $exception
        );
    }

    /**
     * Release the step so that it is attempted again after the given delay.
     *
     * @throws \Illuminate\Workflow\Exceptions\ReleaseStepException
     */
    public function release(DateTimeInterface|DateInterval|int $delay = 0): never
    {
        throw new ReleaseStepException($this->step, $this->timeFrom($delay));
    }
}
