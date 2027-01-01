<?php

namespace Illuminate\Workflow;

use DateTimeInterface;

class RunRecord
{
    public const PURGED_INPUT = 'null';

    /**
     * Create a new run record.
     *
     * @param  array<string, string>  $attributes
     */
    public function __construct(
        public string $id,
        public string $workflow,
        public string $input,
        public string $context,
        public string $connection,
        public string $queue,
        public Status $status,
        public ?string $output = null,
        public ?string $error = null,
        public ?DateTimeInterface $wakeAt = null,
        public ?DateTimeInterface $createdAt = null,
        public ?DateTimeInterface $finishedAt = null,
        public array $attributes = [],
        public bool $purge = false,
    ) {
    }

    /**
     * Create a pending run record from a new run payload.
     */
    public static function fromNewRun(NewRun $run): self
    {
        return new self(
            id: $run->id,
            workflow: $run->workflow,
            input: $run->input,
            context: $run->context,
            connection: $run->connection,
            queue: $run->queue,
            status: Status::Pending,
            wakeAt: $run->wakeAt,
            createdAt: $run->createdAt,
            attributes: $run->attributes,
            purge: $run->purge,
        );
    }

    /**
     * Track consecutive attempts by workers that cannot resolve this workflow.
     */
    public function incrementMissingWorkflowAttempts(): int
    {
        $context = json_decode($this->context, true, flags: JSON_THROW_ON_ERROR);
        $context['missing_workflow_attempts'] = ($context['missing_workflow_attempts'] ?? 0) + 1;

        $this->context = json_encode($context, JSON_THROW_ON_ERROR);

        return $context['missing_workflow_attempts'];
    }

    /**
     * Return the updated context only when a previously missing workflow was found.
     */
    public function clearMissingWorkflowAttempts(): ?string
    {
        if ($this->context === '{}') {
            return null;
        }

        $context = json_decode($this->context, true, flags: JSON_THROW_ON_ERROR);

        unset($context['missing_workflow_attempts']);

        return json_encode((object) $context, JSON_THROW_ON_ERROR);
    }

    /**
     * Apply an advance outcome to the record.
     */
    public function end(Outcome $outcome, DateTimeInterface $now): void
    {
        $this->context = $outcome->context ?? $this->context;

        if ($outcome->status === Status::Completed) {
            $this->status = Status::Completed;
            $this->output = $outcome->output;
            $this->wakeAt = null;
            $this->finishedAt = $now;
        } elseif ($outcome->status === Status::Failed) {
            $this->status = Status::Failed;
            $this->error = $outcome->error;
            $this->wakeAt = null;
            $this->finishedAt = $now;
        } else {
            $this->status = Status::Waiting;
            $this->wakeAt = $outcome->wakeAt;
        }

        if ($this->shouldPurge()) {
            $this->forgetData();
        }
    }

    /**
     * Mark the run as cancelled.
     */
    public function cancel(string $reason, DateTimeInterface $now): void
    {
        $this->status = Status::Cancelled;
        $this->wakeAt = null;
        $this->finishedAt = $now;

        if ($this->shouldPurge()) {
            $this->forgetData();
        }

        $this->error = $reason;
    }

    /**
     * Determine if the run's payload should be purged now that it has ended.
     *
     * Failed runs keep their payload so that they may be inspected and retried.
     */
    public function shouldPurge(): bool
    {
        return $this->purge && $this->status->ended() && $this->status !== Status::Failed;
    }

    /**
     * Clear payload data while retaining audit metadata.
     */
    public function forgetData(): void
    {
        $this->input = self::PURGED_INPUT;
        $this->context = '{}';
        $this->output = null;
        $this->error = null;
    }

    /**
     * Determine whether the run's payload has been purged.
     */
    public function purged(): bool
    {
        return $this->input === self::PURGED_INPUT;
    }
}
