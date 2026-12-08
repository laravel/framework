<?php

namespace Illuminate\Workflow;

use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Events\RunCancelled;
use Illuminate\Workflow\Events\RunCompleted;
use Illuminate\Workflow\Events\RunFailed;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\TokenOwnedException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Exceptions\WorkflowSuspended;
use Illuminate\Workflow\Jobs\AdvanceWorkflow;
use Illuminate\Workflow\Stores\DatabaseStore;
use Illuminate\Workflow\Stores\MemoryStore;
use InvalidArgumentException;
use ReflectionClass;
use Throwable;

class WorkflowManager
{
    /**
     * How long an advance holds its run before another may take it.
     */
    public const LEASE_SECONDS = 60;

    /**
     * How long to wait before retrying a held run.
     */
    public const HELD_RETRY_SECONDS = 10;

    /**
     * The registered workflow class names, keyed by workflow name.
     *
     * @var array<string, class-string<\Illuminate\Workflow\Workflow>>
     */
    protected array $workflows = [];

    /**
     * The resolved store instance.
     */
    protected ?Store $store = null;

    /**
     * The registered custom store creators.
     *
     * @var array<string, \Closure>
     */
    protected array $customCreators = [];

    /**
     * Optional callback that intercepts starts instead of persisting them.
     *
     * @var (callable(Workflow, PendingStart, ?string): mixed)|null
     */
    protected $fake = null;

    /**
     * Create a new workflow manager instance.
     */
    public function __construct(
        protected Application $app,
    ) {
    }

    /**
     * Register one or more workflow definitions.
     *
     * @param  class-string<\Illuminate\Workflow\Workflow>|\Illuminate\Workflow\Workflow  ...$workflows
     */
    public function register(string|Workflow ...$workflows): static
    {
        foreach ($workflows as $workflow) {
            if (is_string($workflow)) {
                if (! is_subclass_of($workflow, Workflow::class)) {
                    throw new InvalidArgumentException(
                        "[{$workflow}] is not a workflow: it must extend ".Workflow::class
                    );
                }

                $instance = (new ReflectionClass($workflow))->newInstanceWithoutConstructor();
            } else {
                $instance = $workflow;
            }

            $this->workflows[$instance->workflowName()] = $instance::class;
        }

        return $this;
    }

    /**
     * Get the registered workflow class for a name.
     *
     * @return class-string<\Illuminate\Workflow\Workflow>|null
     */
    public function getWorkflowClass(string $name): ?string
    {
        return $this->workflows[$name] ?? null;
    }

    /**
     * Get the backing store that persists workflow runs.
     */
    public function store(): Store
    {
        return $this->store ??= $this->resolveStore(
            $this->app['config']->get('workflow.store')
        );
    }

    /**
     * Register a custom store creator.
     */
    public function extend(string $driver, Closure $callback): static
    {
        $this->customCreators[$driver] = $callback;

        return $this;
    }

    /**
     * Install a fake that captures starts instead of persisting them.
     *
     * @param  (callable(Workflow, PendingStart, ?string): mixed)|null  $callback
     */
    public function fake(?callable $callback = null): static
    {
        $this->fake = $callback ?? fn () => true;

        return $this;
    }

    /**
     * Start a new run of the given workflow.
     */
    public function start(Workflow $workflow): string
    {
        return $this->newPendingStart()->start($workflow);
    }

    /**
     * Start a run unless an unfinished run already holds the key.
     */
    public function startOnce(string $key, Workflow $workflow): Started
    {
        return $this->newPendingStart()->startOnce($key, $workflow);
    }

    /**
     * Begin a pending start configured for the given connection.
     */
    public function onConnection(?string $connection): PendingStart
    {
        return $this->newPendingStart()->onConnection($connection);
    }

    /**
     * Begin a pending start configured for the given queue.
     */
    public function onQueue(?string $queue): PendingStart
    {
        return $this->newPendingStart()->onQueue($queue);
    }

    /**
     * Begin a pending start delayed by the given number of seconds.
     */
    public function delay(int $seconds): PendingStart
    {
        return $this->newPendingStart()->delay($seconds);
    }

    /**
     * Begin a pending start scheduled for the given time.
     */
    public function delayUntil(DateTimeInterface $time): PendingStart
    {
        return $this->newPendingStart()->delayUntil($time);
    }

    /**
     * Begin a pending start with the given attribute.
     */
    public function attribute(string $name, string $value): PendingStart
    {
        return $this->newPendingStart()->attribute($name, $value);
    }

    /**
     * Begin a pending start that purges payload data when finished.
     */
    public function purgeWhenFinished(): PendingStart
    {
        return $this->newPendingStart()->purgeWhenFinished();
    }

    /**
     * Begin a pending start that claims the given token.
     */
    public function claimToken(string $token): PendingStart
    {
        return $this->newPendingStart()->claimToken($token);
    }

    /**
     * Dispatch a start from a pending start builder.
     */
    public function dispatchStart(PendingStart $pending, Workflow $workflow): string
    {
        return $this->persistStart($pending, $workflow, null)->id;
    }

    /**
     * Dispatch a start-once from a pending start builder.
     */
    public function dispatchStartOnce(PendingStart $pending, string $key, Workflow $workflow): Started
    {
        if ($key === '') {
            throw new WorkflowException('StartOnce needs a key, such as expenses.42.');
        }

        return $this->persistStart($pending, $workflow, $key);
    }

    /**
     * Deliver a resume value to the token's owning run.
     */
    public function resume(string $token, mixed $value): Resumed
    {
        try {
            $encoded = json_encode($value, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new WorkflowException(
                "The value for the token [{$token}] couldn't be encoded as JSON: ".$e->getMessage(),
                previous: $e,
            );
        }

        $outcome = null;

        $deferred = $this->afterCommit(function () use ($token, $encoded, &$outcome) {
            [$owner, $due] = $this->store()->resume($token, $encoded);

            if ($owner === null || $owner === '') {
                $outcome = Resumed::NotFound;

                return;
            }

            $outcome = Resumed::Delivered;

            if (! $due) {
                return;
            }

            $record = $this->store()->find($owner);

            if ($record === null) {
                return;
            }

            $this->schedule($owner, $record->connection, $record->queue, null);
        });

        if ($deferred) {
            return Resumed::OnCommit;
        }

        return $outcome ?? Resumed::NotFound;
    }

    /**
     * Find a run and its journal entries.
     *
     * @return array{record: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>}|null
     */
    public function find(string $id): ?array
    {
        $record = $this->store()->find($id);

        if ($record === null) {
            return null;
        }

        return [
            'record' => $record,
            'entries' => $this->store()->entries($id),
        ];
    }

    /**
     * Cancel an unfinished run.
     */
    public function cancel(string $id, string $reason = ''): bool
    {
        $record = $this->store()->find($id);

        if ($record === null || $record->status->ended()) {
            return false;
        }

        $cancelled = $this->store()->cancel($id, $reason, new DateTimeImmutable);

        if (! $cancelled) {
            return false;
        }

        $this->events()->dispatch(new RunCancelled($id, $record->workflow, $reason));

        return true;
    }

    /**
     * Retry a failed run from its failed step.
     */
    public function retry(string $id): bool
    {
        $record = $this->store()->find($id);

        if ($record === null) {
            return false;
        }

        $retried = $this->store()->retry($id, new DateTimeImmutable);

        if (! $retried) {
            return false;
        }

        $this->schedule($id, $record->connection, $record->queue, null);

        return true;
    }

    /**
     * Schedule an advance for every overdue run.
     */
    public function recover(): int
    {
        $overdue = $this->store()->overdue(new DateTimeImmutable);

        foreach ($overdue as $run) {
            $this->schedule($run->id, $run->connection, $run->queue, null);
        }

        return count($overdue);
    }

    /**
     * Execute a single advance of the run without enqueueing its next wake-up.
     *
     * @param  array<string, string>  $replacements
     */
    public function advance(string $id, array $replacements = []): void
    {
        $this->performAdvance($id, $replacements);
    }

    /**
     * Advance the run once and schedule its next wake-up when needed.
     */
    public function wake(string $id): void
    {
        $result = $this->performAdvance($id, []);

        if ($result['held']) {
            $record = $this->store()->find($id);

            if ($record !== null) {
                $this->schedule(
                    $id,
                    $record->connection,
                    $record->queue,
                    (new DateTimeImmutable)->modify('+'.static::HELD_RETRY_SECONDS.' seconds'),
                );
            }

            return;
        }

        if ($result['wake_at'] !== null && $result['record'] !== null) {
            $this->schedule(
                $id,
                $result['record']->connection,
                $result['record']->queue,
                $result['wake_at'],
            );
        }
    }

    /**
     * Dispatch an AdvanceWorkflow job for the run.
     */
    public function schedule(string $id, string $connection, string $queue, ?DateTimeInterface $at): void
    {
        $pending = AdvanceWorkflow::dispatch($id)
            ->onConnection($connection !== '' ? $connection : null)
            ->onQueue($queue !== '' ? $queue : null);

        if ($at !== null && $at > new DateTimeImmutable) {
            $pending->delay($at);
        }
    }

    /**
     * Create a fresh pending start builder.
     */
    protected function newPendingStart(): PendingStart
    {
        return new PendingStart($this);
    }

    /**
     * Persist a new run and enqueue its first advance.
     */
    protected function persistStart(PendingStart $pending, Workflow $workflow, ?string $unique): Started
    {
        $name = $workflow->workflowName();

        if (! isset($this->workflows[$name])) {
            throw new WorkflowException(
                "[{$name}] isn't a workflow the application knows: register it with WorkflowManager::register()."
            );
        }

        $run = $this->newRun($pending, $workflow, $unique);

        if ($this->fake !== null) {
            ($this->fake)($workflow, $pending, $unique);

            return new Started($run->id, StartOutcome::New);
        }

        $started = null;

        $deferred = $this->afterCommit(function () use ($run, &$started) {
            try {
                $existing = $this->store()->create($run);
            } catch (TokenOwnedException $e) {
                throw new WorkflowException(
                    "The workflow {$run->workflow} can't claim the token [{$e->token}], which the unfinished run [{$e->owner}] owns.",
                    previous: $e,
                );
            }

            if ($existing !== null && $existing !== '') {
                $started = new Started($existing, StartOutcome::Existing);

                return;
            }

            $started = new Started($run->id, StartOutcome::New);

            $this->schedule($run->id, $run->connection, $run->queue, $run->wakeAt);
        });

        if ($deferred) {
            return new Started($run->id, StartOutcome::OnCommit);
        }

        return $started ?? new Started($run->id, StartOutcome::New);
    }

    /**
     * Build the NewRun payload for a start.
     */
    protected function newRun(PendingStart $pending, Workflow $workflow, ?string $unique): NewRun
    {
        $now = new DateTimeImmutable;
        $wakeAt = $now;

        if ($pending->delayUntil !== null && $pending->delayUntil > $now) {
            $wakeAt = DateTimeImmutable::createFromInterface($pending->delayUntil);
        } elseif ($pending->delay > 0) {
            $wakeAt = $now->modify("+{$pending->delay} seconds");
        }

        $connection = $pending->connection
            ?? $this->app['config']->get('queue.default')
            ?? 'sync';

        $queue = $pending->queue
            ?? $workflow->workflowOptions()->queue
            ?? $this->app['config']->get("queue.connections.{$connection}.queue")
            ?? 'default';

        return new NewRun(
            id: (string) Str::uuid7(),
            workflow: $workflow->workflowName(),
            input: $this->encodeWorkflow($workflow),
            context: '{}',
            connection: $connection,
            queue: $queue,
            createdAt: $now,
            wakeAt: $wakeAt,
            attributes: $pending->attributes,
            unique: $unique,
            purge: $pending->purge,
            tokens: $pending->tokens,
        );
    }

    /**
     * Claim and advance a run, returning scheduling metadata.
     *
     * @param  array<string, string>  $replacements
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function performAdvance(string $id, array $replacements): array
    {
        $claim = $this->store()->claim($id, static::LEASE_SECONDS);

        return match ($claim->state) {
            ClaimState::Held => ['held' => true, 'wake_at' => null, 'record' => null],
            ClaimState::Ended => ['held' => false, 'wake_at' => null, 'record' => null],
            ClaimState::Claimed => $this->advanceClaimed($claim, $replacements),
        };
    }

    /**
     * Drive a claimed run through one Handle invocation.
     *
     * @param  array<string, string>  $replacements
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function advanceClaimed(Claim $claim, array $replacements): array
    {
        $record = $claim->run;
        $lease = $claim->lease;
        $now = new DateTimeImmutable;

        $class = $this->workflows[$record->workflow] ?? null;

        if ($class === null) {
            return $this->failAdvance(
                $record,
                $lease,
                null,
                new WorkflowException(
                    "The workflow {$record->workflow} isn't one the application knows: register it with WorkflowManager::register()."
                ),
            );
        }

        try {
            $workflow = $this->decodeWorkflow($record->input, $class);
        } catch (Throwable $e) {
            return $this->failAdvance($record, $lease, null, $e);
        }

        $run = new Run(
            id: $record->id,
            lease: $lease,
            workflow: $record->workflow,
            startedAt: $record->createdAt ?? $now,
            store: $this->store(),
            entries: $claim->entries,
            attributes: $record->attributes,
            replacements: $replacements,
        );

        try {
            $output = $workflow->handle($run);

            try {
                $encoded = json_encode($output, JSON_THROW_ON_ERROR);
            } catch (Throwable $e) {
                return $this->failAdvance(
                    $record,
                    $lease,
                    $workflow,
                    new WorkflowException(
                        "The workflow {$record->workflow} returned a value that doesn't encode as JSON: ".$e->getMessage(),
                        previous: $e,
                    ),
                );
            }

            if ($run->attributes() != $record->attributes) {
                try {
                    $this->store()->setAttributes($record->id, $lease, $run->attributes());
                } catch (LeaseLostException) {
                    return ['held' => false, 'wake_at' => null, 'record' => null];
                }
            }

            try {
                $this->store()->release(
                    $record->id,
                    $lease,
                    new Outcome(Status::Completed, output: $encoded),
                    $now,
                );
            } catch (LeaseLostException) {
                return ['held' => false, 'wake_at' => null, 'record' => null];
            }

            $this->events()->dispatch(new RunCompleted($record->id, $record->workflow));

            return ['held' => false, 'wake_at' => null, 'record' => null];
        } catch (WorkflowSuspended $e) {
            if ($run->attributes() != $record->attributes) {
                try {
                    $this->store()->setAttributes($record->id, $lease, $run->attributes());
                } catch (LeaseLostException) {
                    return ['held' => false, 'wake_at' => null, 'record' => null];
                }
            }

            try {
                $this->store()->release(
                    $record->id,
                    $lease,
                    new Outcome(Status::Waiting, wakeAt: $e->wakeAt),
                    $now,
                );
            } catch (LeaseLostException) {
                return ['held' => false, 'wake_at' => null, 'record' => null];
            }

            if ($record->wakeAt !== null
                && $e->wakeAt !== null
                && $record->wakeAt == $e->wakeAt
                && $e->wakeAt > $now) {
                return ['held' => false, 'wake_at' => null, 'record' => null];
            }

            return ['held' => false, 'wake_at' => $e->wakeAt, 'record' => $record];
        } catch (LeaseLostException) {
            return ['held' => false, 'wake_at' => null, 'record' => null];
        } catch (Throwable $e) {
            return $this->failAdvance($record, $lease, $workflow, $e);
        }
    }

    /**
     * Permanently fail a claimed advance.
     *
     * @return array{held: bool, wake_at: ?\DateTimeInterface, record: ?\Illuminate\Workflow\RunRecord}
     */
    protected function failAdvance(RunRecord $record, string $lease, ?Workflow $workflow, Throwable $error): array
    {
        try {
            $this->store()->release(
                $record->id,
                $lease,
                new Outcome(Status::Failed, error: $error->getMessage()),
                new DateTimeImmutable,
            );
        } catch (LeaseLostException) {
            return ['held' => false, 'wake_at' => null, 'record' => null];
        }

        if ($workflow === null) {
            try {
                $workflow = $this->decodeWorkflow($record->input);
            } catch (Throwable) {
                $workflow = null;
            }
        }

        if ($workflow !== null) {
            try {
                $workflow->failed($error);
            } catch (Throwable) {
                //
            }
        }

        $this->events()->dispatch(new RunFailed($record->id, $record->workflow, $error));

        return ['held' => false, 'wake_at' => null, 'record' => null];
    }

    /**
     * Encode a workflow instance for persistence.
     */
    protected function encodeWorkflow(Workflow $workflow): string
    {
        return json_encode([
            'class' => $workflow::class,
            'data' => get_object_vars($workflow),
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * Rehydrate a workflow instance from stored input.
     *
     * @param  class-string<\Illuminate\Workflow\Workflow>|null  $expected
     */
    protected function decodeWorkflow(string $input, ?string $expected = null): Workflow
    {
        $payload = json_decode($input, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($payload) || ! isset($payload['class'])) {
            throw new WorkflowException('The workflow input is missing a class name.');
        }

        $class = $payload['class'];

        if (! is_string($class) || ! is_subclass_of($class, Workflow::class)) {
            throw new WorkflowException("The workflow class [{$class}] is invalid.");
        }

        if ($expected !== null && $class !== $expected && ! is_subclass_of($class, $expected)) {
            // Prefer the registered class when the stored class differs.
            $class = $expected;
        }

        $instance = (new ReflectionClass($class))->newInstanceWithoutConstructor();

        foreach (($payload['data'] ?? []) as $property => $value) {
            if (! is_string($property)) {
                continue;
            }

            if ((new ReflectionClass($instance))->hasProperty($property)) {
                $reflection = (new ReflectionClass($instance))->getProperty($property);
                $reflection->setValue($instance, $value);
            } else {
                $instance->{$property} = $value;
            }
        }

        return $instance;
    }

    /**
     * Resolve a store driver by name.
     */
    protected function resolveStore(?string $driver): Store
    {
        $driver = $driver ?: (
            $this->app->environment('testing') ? 'memory' : 'database'
        );

        if (isset($this->customCreators[$driver])) {
            return ($this->customCreators[$driver])($this->app);
        }

        return match ($driver) {
            'memory' => new MemoryStore,
            'database' => new DatabaseStore(
                $this->workflowConnection(),
                (string) $this->app['config']->get('workflow.prefix', ''),
            ),
            default => throw new InvalidArgumentException("Workflow store [{$driver}] is not supported."),
        };
    }

    /**
     * Get the database connection used by the workflow store.
     */
    protected function workflowConnection(): ConnectionInterface
    {
        $name = $this->app['config']->get('workflow.connection');

        return $this->app['db']->connection($name);
    }

    /**
     * Run a callback after the current database transaction commits.
     *
     * Returns true when the callback was deferred until commit.
     */
    protected function afterCommit(callable $callback): bool
    {
        $connection = $this->currentDatabaseConnection();

        if ($connection !== null && $connection->transactionLevel() > 0) {
            $connection->afterCommit($callback);

            return true;
        }

        $callback();

        return false;
    }

    /**
     * Get the active database connection when one is available.
     */
    protected function currentDatabaseConnection(): ?ConnectionInterface
    {
        if (! $this->app->bound('db')) {
            return null;
        }

        try {
            return $this->app['db']->connection(
                $this->app['config']->get('workflow.connection')
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Get the event dispatcher.
     */
    protected function events(): EventDispatcher
    {
        return $this->app['events'];
    }
}
