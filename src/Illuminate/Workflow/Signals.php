<?php

namespace Illuminate\Workflow;

use DateTimeInterface;
use Illuminate\Workflow\Exceptions\FatalException;
use Illuminate\Workflow\Exceptions\RetryAfterException;
use Throwable;

class Signals
{
    /**
     * Mark a step failure as permanent so the step fails without retrying.
     */
    public static function fatal(Throwable $e): FatalException
    {
        return new FatalException($e);
    }

    /**
     * Schedule the step's next attempt after the given number of seconds.
     */
    public static function retryAfter(int $seconds, Throwable $e): RetryAfterException
    {
        return new RetryAfterException($e, afterSeconds: $seconds);
    }

    /**
     * Schedule the step's next attempt at the given time.
     */
    public static function retryAt(DateTimeInterface $at, Throwable $e): RetryAfterException
    {
        return new RetryAfterException($e, at: $at);
    }

    /**
     * Get the attempt metadata for the currently executing step.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public static function currentStep(): Attempt
    {
        return Run::currentAttempt();
    }
}
