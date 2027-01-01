<?php

namespace Illuminate\Workflow;

use Illuminate\Container\Container;
use Throwable;

/**
 * @method mixed handle(\Illuminate\Workflow\Run $run)
 */
abstract class Workflow
{
    /**
     * Start a new run of the workflow.
     *
     * @param  mixed  ...$arguments
     */
    public static function start(...$arguments): string
    {
        return Container::getInstance()->make('workflow')->start(new static(...$arguments));
    }

    /**
     * Start a run of the workflow unless an unfinished run already holds the key.
     *
     * @param  mixed  ...$arguments
     */
    public static function startOnce(string $key, ...$arguments): Started
    {
        return Container::getInstance()->make('workflow')->startOnce($key, new static(...$arguments));
    }

    /**
     * Handle a permanent workflow failure.
     */
    public function failed(Throwable $exception): void
    {
        //
    }

    /**
     * Handle the run being cancelled, such as by undoing completed steps.
     *
     * Steps may not be run from this method, since the run has already ended.
     */
    public function cancelled(string $reason): void
    {
        //
    }
}
