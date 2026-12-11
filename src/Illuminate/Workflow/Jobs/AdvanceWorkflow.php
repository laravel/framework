<?php

namespace Illuminate\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Workflow\WorkflowManager;

class AdvanceWorkflow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 10;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var array<int, int>
     */
    public array $backoff = [1, 5, 10, 30, 60];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $runId,
        public ?string $store = null,
        public ?int $wakeAt = null,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(WorkflowManager $workflows): void
    {
        $workflows->store($this->store)->wake(
            $this->runId, $this->job instanceof SyncJob ? null : $this->wakeAt
        );
    }
}
