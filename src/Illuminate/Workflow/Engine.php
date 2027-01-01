<?php

namespace Illuminate\Workflow;

use DateInterval;
use DateTimeInterface;
use Illuminate\Bus\UniqueLock;
use Illuminate\Contracts\Bus\Dispatcher as Bus;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Support\Str;
use Illuminate\Workflow\Concerns\InteractsWithTime;
use Illuminate\Workflow\Contracts\Dispatcher;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Events\WorkflowCancelled;
use Illuminate\Workflow\Events\WorkflowCompleted;
use Illuminate\Workflow\Events\WorkflowFailed;
use Illuminate\Workflow\Events\WorkflowStarted;
use Illuminate\Workflow\Exceptions\InvalidWorkflowException;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Exceptions\WorkflowNotFoundException;
use Illuminate\Workflow\Jobs\AdvanceWorkflow;
use Illuminate\Workflow\Jobs\RecoverWorkflow;
use Throwable;

class Engine implements Dispatcher
{
    use InteractsWithTime;

    /**
     * The default number of seconds an advance holds its run before another worker may take it.
     */
    public const LEASE_SECONDS = 60;

    /**
     * The number of seconds to wait before retrying a run held by another worker.
     */
    public const HELD_RETRY_SECONDS = 10;

    /**
     * Indicates if advance jobs should be dispatched to the queue.
     */
    protected bool $scheduling = true;

    /**
     * Create a new workflow engine instance.
     */
    public function __construct(
        protected string $name,
        protected Store $store,
        protected WorkflowManager $manager,
        protected Container $container,
        protected EventDispatcher $events,
        protected int $leaseSeconds = self::LEASE_SECONDS,
        protected WorkflowSerializer $serializer = new WorkflowSerializer,
    ) {
    }

    /**
     * Start a new run of the workflow.
     */
    public function start(Workflow $workflow): string
    {
        return $this->newPendingStart()->start($workflow);
    }

    /**
     * Start a run of the workflow unless an unfinished run already holds the key.
     */
    public function startOnce(string $key, Workflow $workflow): Started
    {
        return $this->newPendingStart()->startOnce($key, $workflow);
    }

    /**
     * Begin a pending start on the given queue connection.
     */
    public function onConnection(?string $connection): PendingStart
    {
        return $this->newPendingStart()->onConnection($connection);
    }

    /**
     * Begin a pending start on the given queue.
     */
    public function onQueue(?string $queue): PendingStart
    {
        return $this->newPendingStart()->onQueue($queue);
    }

    /**
     * Begin a pending start with a delayed first advance.
     */
    public function delay(DateTimeInterface|DateInterval|int|null $delay): PendingStart
    {
        return $this->newPendingStart()->delay($delay);
    }

    /**
     * Begin a pending start with the given attribute.
     */
    public function attribute(string $name, string $value): PendingStart
    {
        return $this->newPendingStart()->attribute($name, $value);
    }

    /**
     * Begin a pending start with the given attributes.
     *
     * @param  array<string, string>  $attributes
     */
    public function withAttributes(array $attributes): PendingStart
    {
        return $this->newPendingStart()->withAttributes($attributes);
    }

    /**
     * Begin a pending start that purges the run's payload data when it finishes.
     */
    public function purgeWhenFinished(bool $purge = true): PendingStart
    {
        return $this->newPendingStart()->purgeWhenFinished($purge);
    }

    /**
     * Begin a pending start that claims the given token.
     */
    public function claimToken(string $token): PendingStart
    {
        return $this->newPendingStart()->claimToken($token);
    }

    /**
     * {@inheritdoc}
     */
    public function dispatchStart(PendingStart $pending, Workflow $workflow): string
    {
        return $this->persistStart($pending, $workflow, null)->id;
    }

    /**
     * {@inheritdoc}
     */
    public function dispatchStartOnce(PendingStart $pending, string $key, Workflow $workflow): Started
    {
        if ($key === '') {
            throw new WorkflowException('A key is required to start a workflow once.');
        }

        return $this->persistStart($pending, $workflow, $key);
    }

    /**
     * Deliver a value to the run that owns the token.
     */
    public function resume(string $token, mixed $value): Resumed
    {
        try {
            $encoded = json_encode($value, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new WorkflowException("Unable to encode the value for token [{$token}] as JSON: {$e->getMessage()}", previous: $e);
        }

        [$owner, $due] = $this->store->resume($token, $encoded);

        if ($owner === null || $owner === '') {
            return Resumed::NotFound;
        }

        if (! $due) {
            return Resumed::Buffered;
        }

        if (($record = $this->store->find($owner)) !== null) {
            $this->schedule($owner, $record->connection, $record->queue);
        }

        return Resumed::Delivered;
    }

    /**
     * Find a run and its journal entries.
     *
     * @return array{record: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>}|null
     */
    public function find(string $id): ?array
    {
        $record = $this->store->find($id);

        if ($record === null) {
            return null;
        }

        return ['record' => $record, 'entries' => $this->store->entries($id)];
    }

    /**
     * List runs matching the filter, newest first.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    public function list(Filter $filter = new Filter): array
    {
        return $this->store->list($filter);
    }

    /**
     * Cancel an unfinished run.
     */
    public function cancel(string $id, string $reason = ''): bool
    {
        $record = $this->store->find($id);

        if ($record === null || $record->status->ended()) {
            return false;
        }

        try {
            $workflow = $this->serializer->decode($this->manager->resolveWorkflow($record->workflow), $record->input);
        } catch (Throwable $e) {
            $this->report($e);

            $workflow = null;
        }

        if (! $this->store->cancel($id, $reason, $this->currentTime())) {
            return false;
        }

        if ($workflow !== null) {
            try {
                $workflow->cancelled($reason);
            } catch (Throwable $e) {
                $this->report($e);
            }
        }

        $this->events->dispatch(new WorkflowCancelled($id, $record->workflow, $reason));

        return true;
    }

    /**
     * Retry a failed run from its failed step.
     */
    public function retry(string $id): bool
    {
        $record = $this->store->find($id);

        if ($record === null || $record->status !== Status::Failed) {
            return false;
        }

        $this->ensureRetryable($record, $this->store->entries($id));

        if (! $this->store->retry($id, $this->currentTime())) {
            return false;
        }

        $this->schedule($id, $record->connection, $record->queue);

        return true;
    }

    /**
     * Ensure the failed run did not go on to run other steps, such as compensation, that a retry would leave in place.
     *
     * @param  array<\Illuminate\Workflow\Entry>  $entries
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    protected function ensureRetryable(RunRecord $record, array $entries): void
    {
        $failed = null;

        foreach ($entries as $entry) {
            if ($failed !== null) {
                throw new WorkflowException(
                    "Workflow run [{$record->id}] reached [{$entry->name}] after step [{$failed->name}] failed, such as to compensate for it. Start a new run instead of retrying it."
                );
            }

            if ($entry->status === Status::Failed) {
                $failed = $entry;
            }
        }
    }

    /**
     * Schedule an advance for every overdue run.
     *
     * Runs are only considered overdue once their wake-up is a full lease late, so jobs that are
     * merely waiting in a busy queue are not scheduled twice.
     */
    public function recover(): int
    {
        $count = 0;
        $overdue = $this->store->overdue($this->currentTime()->subSeconds($this->leaseSeconds));

        foreach ($overdue as $run) {
            if ($this->schedule($run->id, $run->connection, $run->queue, job: RecoverWorkflow::class)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Delete finished runs that finished before the given time.
     */
    public function prune(DateTimeInterface $before): int
    {
        return $this->store->prune($before);
    }

    /**
     * Advance the run once without scheduling its next wake-up.
     *
     * @internal
     *
     * @param  array<string, string>  $replacements  JSON-encoded step outputs keyed by step name.
     */
    public function advance(string $id, array $replacements = []): void
    {
        $this->performAdvance($id, $replacements);
    }

    /**
     * Advance the run once and schedule its next wake-up.
     *
     * @internal
     */
    public function wake(string $id, ?int $scheduledFor = null): void
    {
        $result = $this->performAdvance($id, []);

        if ($result->held) {
            if (($record = $this->store->find($id)) !== null) {
                $this->schedule($id, $record->connection, $record->queue, $this->currentTime()->addSeconds(static::HELD_RETRY_SECONDS));
            }

            return;
        }

        if ($result->wakeAt === null || $result->record === null) {
            return;
        }

        if ($this->alreadyScheduled($result->record, $result->wakeAt, $scheduledFor)) {
            return;
        }

        $this->schedule($id, $result->record->connection, $result->record->queue, $result->wakeAt);
    }

    /**
     * Stop dispatching advance jobs to the queue.
     *
     * @return $this
     */
    public function withoutScheduling(): static
    {
        $this->scheduling = false;

        return $this;
    }

    /**
     * Get the name of the store backing the engine.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get the store backing the engine.
     */
    public function getStore(): Store
    {
        return $this->store;
    }

    /**
     * Create a new pending start.
     */
    public function newPendingStart(): PendingStart
    {
        return new PendingStart($this);
    }

    /**
     * Dispatch a job that advances the run once its current database transactions commit.
     *
     * @param  class-string<\Illuminate\Workflow\Jobs\AdvanceWorkflow>  $job
     */
    protected function schedule(string $id, string $connection, string $queue, ?DateTimeInterface $at = null, string $job = AdvanceWorkflow::class): bool
    {
        if (! $this->scheduling) {
            return false;
        }

        $at = $at !== null && $at > $this->currentTime() ? static::asTime($at)->ceilSecond() : null;

        $advance = (new $job($id, $this->name, $at?->getTimestamp()))
            ->onConnection($connection !== '' ? $connection : null)
            ->onQueue($queue !== '' ? $queue : null)
            ->afterCommit();

        if ($at !== null) {
            $advance->delay($at);
        }

        $lock = $advance instanceof RecoverWorkflow ? $this->container->make(UniqueLock::class) : null;

        if ($lock && ! $lock->acquire($advance)) {
            return false;
        }

        try {
            $this->container->make(Bus::class)->dispatch($advance);
        } catch (Throwable $e) {
            $lock?->release($advance);

            throw $e;
        }

        return true;
    }

    /**
     * Persist a new run and schedule its first advance.
     */
    protected function persistStart(PendingStart $pending, Workflow $workflow, ?string $unique): Started
    {
        $definition = $this->manager->define($workflow);

        $run = $this->newRun($pending, $workflow, $definition, $unique);

        $existing = $this->store->create($run);

        if ($existing !== null && $existing !== '') {
            return new Started($existing, StartOutcome::Existing);
        }

        $this->events->dispatch(new WorkflowStarted($run->id, $run->workflow));

        $this->schedule($run->id, $run->connection, $run->queue, $run->wakeAt);

        return new Started($run->id, StartOutcome::New);
    }

    /**
     * Build the persistence payload for a new run.
     */
    protected function newRun(PendingStart $pending, Workflow $workflow, Definition $definition, ?string $unique): NewRun
    {
        $now = $this->currentTime();

        $config = $this->container->make('config');

        $connection = $pending->connection
            ?? $definition->connection
            ?? $config->get('queue.default')
            ?? 'sync';

        $queue = $pending->queue
            ?? $definition->queue
            ?? $config->get("queue.connections.{$connection}.queue")
            ?? 'default';

        return new NewRun(
            id: (string) Str::uuid7(),
            workflow: $definition->name,
            input: $this->serializer->encode($workflow),
            context: '{}',
            connection: $connection,
            queue: $queue,
            createdAt: $now,
            wakeAt: $pending->delay === null ? $now : $this->timeFrom($pending->delay, $now),
            attributes: $pending->attributes,
            unique: $unique,
            purge: $pending->purge ?? $definition->purge,
            tokens: $pending->tokens,
        );
    }

    /**
     * Claim and advance a run.
     *
     * @param  array<string, string>  $replacements
     */
    protected function performAdvance(string $id, array $replacements): AdvanceResult
    {
        $claim = $this->store->claim($id, $this->leaseSeconds);

        return match ($claim->state) {
            ClaimState::Held => new AdvanceResult(held: true),
            ClaimState::Ended => new AdvanceResult,
            ClaimState::Claimed => $this->advanceClaimed($claim, $replacements),
        };
    }

    /**
     * Run the claimed workflow's handle method once.
     *
     * @param  array<string, string>  $replacements
     */
    protected function advanceClaimed(Claim $claim, array $replacements): AdvanceResult
    {
        $record = $claim->run;
        $lease = $claim->lease;
        $done = new AdvanceResult;

        try {
            $workflow = $this->serializer->decode($this->manager->resolveWorkflow($record->workflow), $record->input);
            $definition = Definition::for($workflow);
        } catch (WorkflowNotFoundException $e) {
            return $this->postponeAdvance($record, $lease, $e);
        } catch (Throwable $e) {
            return $this->failAdvance($record, $lease, null, $e);
        }

        if (! method_exists($workflow, 'handle')) {
            return $this->failAdvance($record, $lease, $workflow, new InvalidWorkflowException(
                $record->workflow, "Workflow [{$record->workflow}] must define a [handle] method."
            ));
        }

        $execution = new WorkflowExecution($this->container->bound('db') ? $this->container->make('db') : null);

        $run = new Run(
            id: $record->id,
            lease: $lease,
            definition: $definition,
            startedAt: $record->createdAt ?? $this->currentTime(),
            store: $this->store,
            container: $this->container,
            execution: $execution,
            leaseSeconds: $this->leaseSeconds,
            entries: $claim->entries,
            attributes: $record->attributes,
            replacements: $replacements,
        );

        try {
            $output = $execution->execute(fn () => $this->container->call([$workflow, 'handle'], [Run::class => $run]));
        } catch (LeaseLostException) {
            return $done;
        } catch (Throwable $e) {
            return $this->failAdvance($record, $lease, $workflow, $e);
        }

        if ($suspension = $execution->suspension) {
            $suspension->context = $record->clearMissingWorkflowAttempts();

            return $this->releaseLease($record, $lease, $run, $suspension)
                ? new AdvanceResult($record, $suspension->wakeAt)
                : $done;
        }

        try {
            $encoded = json_encode($output, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            return $this->failAdvance($record, $lease, $workflow, new WorkflowException(
                "Unable to encode the output of workflow [{$record->workflow}] as JSON: {$e->getMessage()}", previous: $e
            ));
        }

        if ($this->releaseLease($record, $lease, $run, new Outcome(Status::Completed, output: $encoded))) {
            $this->events->dispatch(new WorkflowCompleted($record->id, $record->workflow, $output));
        }

        return $done;
    }

    /**
     * Persist the run's attributes and release its lease with the given outcome.
     */
    protected function releaseLease(RunRecord $record, string $lease, Run $run, Outcome $outcome): bool
    {
        try {
            if ($run->attributes() != $record->attributes) {
                $this->store->setAttributes($record->id, $lease, $run->attributes());
            }

            $this->store->release($record->id, $lease, $outcome, $this->currentTime());
        } catch (LeaseLostException) {
            return false;
        }

        return true;
    }

    /**
     * Determine if an advance job is already queued for the run's next wake-up.
     *
     * A job that wakes the run before its wake time is due must reschedule itself, since no other job will.
     */
    protected function alreadyScheduled(RunRecord $record, DateTimeInterface $wakeAt, ?int $scheduledFor): bool
    {
        return $record->wakeAt !== null
            && $record->wakeAt == $wakeAt
            && $wakeAt > $this->currentTime()
            && $scheduledFor !== static::asTime($wakeAt)->ceilSecond()->getTimestamp();
    }

    /**
     * Report an unknown workflow and try the run again later, since a worker may be running older code.
     */
    protected function postponeAdvance(RunRecord $record, string $lease, WorkflowNotFoundException $exception): AdvanceResult
    {
        $attempts = $record->incrementMissingWorkflowAttempts();

        if ($attempts >= $this->container->make('config')->get('workflow.missing_workflow_tries', 10)) {
            return $this->failAdvance($record, $lease, null, $exception);
        }

        $this->report($exception);

        $wakeAt = $this->currentTime()->addSeconds($this->leaseSeconds);

        try {
            $this->store->release($record->id, $lease, new Outcome(
                Status::Waiting, wakeAt: $wakeAt, context: $record->context,
            ), $this->currentTime());
        } catch (LeaseLostException) {
            return new AdvanceResult;
        }

        return new AdvanceResult($record, $wakeAt);
    }

    /**
     * Permanently fail a claimed run.
     */
    protected function failAdvance(RunRecord $record, string $lease, ?Workflow $workflow, Throwable $exception): AdvanceResult
    {
        try {
            $this->store->release(
                $record->id, $lease, new Outcome(Status::Failed, error: $exception->getMessage(), context: $record->clearMissingWorkflowAttempts()), $this->currentTime()
            );
        } catch (LeaseLostException) {
            return new AdvanceResult;
        }

        $this->report($exception);

        if ($workflow !== null) {
            try {
                $workflow->failed($exception);
            } catch (Throwable $e) {
                $this->report($e);
            }
        }

        $this->events->dispatch(new WorkflowFailed($record->id, $record->workflow, $exception));

        return new AdvanceResult;
    }

    /**
     * Report an exception through the application's exception handler.
     */
    protected function report(Throwable $exception): void
    {
        if ($this->container->bound(ExceptionHandler::class)) {
            $this->container->make(ExceptionHandler::class)->report($exception);
        }
    }
}
