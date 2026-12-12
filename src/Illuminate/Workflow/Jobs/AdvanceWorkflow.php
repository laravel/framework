<?php

namespace Illuminate\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Date;
use Illuminate\Workflow\WorkflowManager;

class AdvanceWorkflow implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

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
        // Sync queues ignore delays. Leave future work for workflow:recover.
        if ($this->job instanceof SyncJob && $this->wakeAt !== null && $this->wakeAt > Date::now()->getTimestamp()) {
            return;
        }

        $workflows->store($this->store)->wake($this->runId, $this->wakeAt);
    }
}
