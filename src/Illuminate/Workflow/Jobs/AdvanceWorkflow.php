<?php

namespace Illuminate\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Workflow\WorkflowManager;

class AdvanceWorkflow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $runId,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(WorkflowManager $workflows): void
    {
        $workflows->wake($this->runId);
    }
}
