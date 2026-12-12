<?php

namespace Illuminate\Workflow\Contracts;

use Illuminate\Workflow\PendingStart;
use Illuminate\Workflow\Started;
use Illuminate\Workflow\Workflow;

interface Dispatcher
{
    /**
     * Start a run of the workflow using the pending start's options.
     */
    public function dispatchStart(PendingStart $pending, Workflow $workflow): string;

    /**
     * Start a run of the workflow unless an unfinished run already holds the key.
     */
    public function dispatchStartOnce(PendingStart $pending, string $key, Workflow $workflow): Started;
}
