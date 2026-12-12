<?php

namespace Illuminate\Workflow\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;

class RecoverWorkflow extends AdvanceWorkflow implements ShouldBeUniqueUntilProcessing
{
    /**
     * The number of seconds after which the job's unique lock will be released.
     *
     * The lock expires so that a run whose recovery job was itself lost may be recovered again.
     */
    public int $uniqueFor = 600;

    /**
     * Get the unique ID for the job.
     */
    public function uniqueId(): string
    {
        return "{$this->store}:{$this->runId}";
    }
}
