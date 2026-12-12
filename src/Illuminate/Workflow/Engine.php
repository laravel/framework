<?php

namespace Illuminate\Workflow;

use BackedEnum;
use Closure;
use DateInterval;
use DateTimeInterface;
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
use ReflectionClass;
use ReflectionNamedType;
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
            $workflow = $this->decodeWorkflow($record->workflow, $record->input);
        } catch (Throwable) {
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
            if ($entry->status === Status::Failed) {
                $failed = $entry;
            } elseif ($failed !== null) {
                throw new WorkflowException(
                    "Workflow run [{$record->id}] reached [{$entry->name}] after step [{$failed->name}] failed, such as to compensate for it. Start a new run instead of retrying it."
                );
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
        $overdue = $this->store->overdue($this->currentTime()->subSeconds($this->leaseSeconds));

        foreach ($overdue as $run) {
            $this->schedule($run->id, $run->connection, $run->queue, job: RecoverWorkflow::class);
        }

        return count($overdue);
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
     * @param  array<string, string>  $replacements  JSON-encoded step outputs keyed by step name.
     */
    public function advance(string $id, array $replacements = []): void
    {
        $this->performAdvance($id, $replacements);
    }

    /**
     * Advance the run once and schedule its next wake-up.
     */
    public function wake(string $id, ?int $scheduledFor = null): void
    {
        $result = $this->performAdvance($id, []);

        if ($result['held']) {
            if (($record = $this->store->find($id)) !== null) {
                $this->schedule($id, $record->connection, $record->queue, $this->currentTime()->addSeconds(static::HELD_RETRY_SECONDS));
            }

            return;
        }

        if ($result['wake_at'] === null || $result['record'] === null) {
            return;
        }

        if ($this->alreadyScheduled($result['record'], $result['wake_at'], $scheduledFor)) {
            return;
        }

        $this->schedule($id, $result['record']->connection, $result['record']->queue, $result['wake_at']);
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
    protected function schedule(string $id, string $connection, string $queue, ?DateTimeInterface $at = null, string $job = AdvanceWorkflow::class): void
    {
        if (! $this->scheduling) {
            return;
        }

        $at = $at === null ? null : static::asTime($at)->ceilSecond();

        $pending = $job::dispatch($id, $this->name, $at?->getTimestamp())
            ->onConnection($connection !== '' ? $connection : null)
            ->onQueue($queue !== '' ? $queue : null)
            ->afterCommit();

        if ($at !== null && $at > $this->currentTime()) {
            $pending->delay($at);
        }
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
            input: $this->encodeWorkflow($workflow),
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
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function performAdvance(string $id, array $replacements): array
    {
        $claim = $this->store->claim($id, $this->leaseSeconds);

        return match ($claim->state) {
            ClaimState::Held => ['held' => true, 'wake_at' => null, 'record' => null],
            ClaimState::Ended => ['held' => false, 'wake_at' => null, 'record' => null],
            ClaimState::Claimed => $this->advanceClaimed($claim, $replacements),
        };
    }

    /**
     * Run the claimed workflow's handle method once.
     *
     * @param  array<string, string>  $replacements
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function advanceClaimed(Claim $claim, array $replacements): array
    {
        $record = $claim->run;
        $lease = $claim->lease;
        $done = ['held' => false, 'wake_at' => null, 'record' => null];

        try {
            $workflow = $this->decodeWorkflow($record->workflow, $record->input);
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

        $run = new Run(
            id: $record->id,
            lease: $lease,
            definition: Definition::for($workflow),
            startedAt: $record->createdAt ?? $this->currentTime(),
            store: $this->store,
            container: $this->container,
            leaseSeconds: $this->leaseSeconds,
            entries: $claim->entries,
            attributes: $record->attributes,
            replacements: $replacements,
        );

        $output = null;

        try {
            $output = $this->container->call([$workflow, 'handle'], [Run::class => $run]);
        } catch (LeaseLostException) {
            return $done;
        } catch (Throwable $e) {
            if ($run->suspension() === null) {
                return $this->failAdvance($record, $lease, $workflow, $e);
            }
        }

        if (($suspension = $run->suspension()) !== null) {
            return $this->releaseLease($record, $lease, $run, new Outcome(Status::Waiting, wakeAt: $suspension->wakeAt))
                ? ['held' => false, 'wake_at' => $suspension->wakeAt, 'record' => $record]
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
     *
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function postponeAdvance(RunRecord $record, string $lease, WorkflowNotFoundException $exception): array
    {
        $this->report($exception);

        $wakeAt = $this->currentTime()->addSeconds($this->leaseSeconds);

        try {
            $this->store->release($record->id, $lease, new Outcome(Status::Waiting, wakeAt: $wakeAt), $this->currentTime());
        } catch (LeaseLostException) {
            return ['held' => false, 'wake_at' => null, 'record' => null];
        }

        return ['held' => false, 'wake_at' => $wakeAt, 'record' => $record];
    }

    /**
     * Permanently fail a claimed run.
     *
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function failAdvance(RunRecord $record, string $lease, ?Workflow $workflow, Throwable $exception): array
    {
        try {
            $this->store->release(
                $record->id, $lease, new Outcome(Status::Failed, error: $exception->getMessage()), $this->currentTime()
            );
        } catch (LeaseLostException) {
            return ['held' => false, 'wake_at' => null, 'record' => null];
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

        return ['held' => false, 'wake_at' => null, 'record' => null];
    }

    /**
     * Encode the workflow's properties for persistence.
     */
    protected function encodeWorkflow(Workflow $workflow): string
    {
        $properties = [];

        foreach ((new ReflectionClass($workflow))->getProperties() as $property) {
            if (! $property->isStatic() && $property->isInitialized($workflow)) {
                $properties[$property->getName()] = $this->ensureStorable(
                    $workflow, $property->getName(), $property->getValue($workflow)
                );
            }
        }

        try {
            return json_encode((object) $properties, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new WorkflowException(
                'Unable to encode the properties of workflow ['.$workflow::class."] as JSON: {$e->getMessage()}", previous: $e
            );
        }
    }

    /**
     * Ensure the property value survives being stored as JSON and restored.
     */
    protected function ensureStorable(Workflow $workflow, string $property, mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $this->ensureStorable($workflow, $property, $item);
            }
        } elseif (is_object($value) && ! $value instanceof BackedEnum) {
            throw new WorkflowException(sprintf(
                'Property [%s] of workflow [%s] holds an instance of [%s]. Workflows may only hold scalars, arrays, and backed enums, so store an identifier such as a model key instead.',
                $property, $workflow::class, $value::class,
            ));
        }

        return $value;
    }

    /**
     * Restore a workflow instance from its stored properties.
     */
    protected function decodeWorkflow(string $name, string $input): Workflow
    {
        $class = $this->manager->resolveWorkflow($name);

        $properties = json_decode($input, true, 512, JSON_THROW_ON_ERROR);

        $reflection = new ReflectionClass($class);

        $workflow = $reflection->newInstanceWithoutConstructor();

        foreach ($reflection->getProperties() as $property) {
            if ($property->isStatic() || ! array_key_exists($property->getName(), $properties ?? [])) {
                continue;
            }

            $name = $property->getName();
            $value = $properties[$name];
            $type = $property->getType();

            if ($value !== null && $type instanceof ReflectionNamedType && is_subclass_of($type->getName(), BackedEnum::class)) {
                $value = $type->getName()::from($value);
            }

            Closure::bind(function ($workflow) use ($name, $value) {
                $workflow->{$name} = $value;
            }, null, $property->getDeclaringClass()->getName())($workflow);
        }

        return $workflow;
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
