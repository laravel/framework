<?php

namespace Illuminate\Workflow;

use DateInterval;
use DateTimeInterface;
use Illuminate\Container\Container as ContainerInstance;
use Illuminate\Contracts\Container\Container;
use Illuminate\Workflow\Concerns\InteractsWithTime;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Exceptions\DuplicateOperationException;
use Illuminate\Workflow\Exceptions\FailStepException;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\ReleaseStepException;
use Illuminate\Workflow\Exceptions\StepFailedException;
use Illuminate\Workflow\Exceptions\StepTimedOutException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Exceptions\WorkflowSuspended;
use Throwable;

class Run
{
    use InteractsWithTime;

    /**
     * The maximum number of inbox reads per run.
     */
    public const INBOX_READS = 1000;

    /**
     * The journal entries keyed by "kind:name".
     *
     * @var array<string, \Illuminate\Workflow\Entry>
     */
    protected array $journal = [];

    /**
     * The operations reached during this advance.
     *
     * @var array<string, bool>
     */
    protected array $reached = [];

    /**
     * The number of unnamed sleeps reached during this advance.
     */
    protected int $sleeps = 0;

    /**
     * The number of tokens generated during this advance.
     */
    protected int $tokens = 0;

    /**
     * The suspension that ended this advance, if any.
     */
    protected ?WorkflowSuspended $suspension = null;

    /**
     * The step callback currently executing, if any.
     */
    protected ?string $activeStep = null;

    /**
     * Create a new run advance instance.
     *
     * @param  iterable<\Illuminate\Workflow\Entry>  $entries
     * @param  array<string, string>  $attributes
     * @param  array<string, string>  $replacements  JSON-encoded step outputs keyed by step name.
     */
    public function __construct(
        protected string $id,
        protected string $lease,
        protected Definition $definition,
        protected DateTimeInterface $startedAt,
        protected Store $store,
        protected Container $container,
        protected int $leaseSeconds = Engine::LEASE_SECONDS,
        iterable $entries = [],
        protected array $attributes = [],
        protected array $replacements = [],
    ) {
        foreach ($entries as $entry) {
            $this->journal[$this->entryKey($entry->kind, $entry->name)] = $entry;
        }
    }

    /**
     * Get the run ID.
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Get the time the run started.
     */
    public function startedAt(): DateTimeInterface
    {
        return $this->startedAt;
    }

    /**
     * Get the run's attributes.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->attributes;
    }

    /**
     * Set an attribute on the run.
     */
    public function setAttribute(string $name, string $value): void
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Open a multi-value inbox for the given token.
     */
    public function inbox(string $token): Inbox
    {
        return new Inbox($this, $token);
    }

    /**
     * Execute the callback once and record its return value under the given name.
     *
     * @param  array<int, int>|int|null  $backoff
     *
     * @throws \Illuminate\Workflow\Exceptions\StepFailedException
     */
    public function step(string $name, callable $callback, ?int $tries = null, array|int|null $backoff = null, ?int $timeout = null): mixed
    {
        $output = $this->executeStep($name, $callback, $tries, $backoff, $timeout);

        return $output === '' ? null : json_decode($output, true);
    }

    /**
     * Execute the callback once, discarding its return value.
     *
     * @param  array<int, int>|int|null  $backoff
     *
     * @throws \Illuminate\Workflow\Exceptions\StepFailedException
     */
    public function do(string $name, callable $callback, ?int $tries = null, array|int|null $backoff = null, ?int $timeout = null): void
    {
        $this->executeStep($name, $callback, $tries, $backoff, $timeout, discard: true);
    }

    /**
     * Suspend the run for the given duration.
     */
    public function sleep(DateTimeInterface|DateInterval|int $duration, ?string $name = null): void
    {
        $this->performSleep($duration, $name);
    }

    /**
     * Suspend the run until the given time.
     */
    public function sleepUntil(DateTimeInterface $time, ?string $name = null): void
    {
        $this->performSleep($time, $name);
    }

    /**
     * Suspend the run until a value is resumed for the token.
     */
    public function waitFor(string $token): mixed
    {
        [$value] = $this->wait(Kind::Wait, $token, $token, 1, null);

        return $value;
    }

    /**
     * Wait for a value to be resumed for the token, giving up after the timeout.
     *
     * @return array{0: mixed, 1: bool}
     */
    public function waitWithin(string $token, DateTimeInterface|DateInterval|int $timeout): array
    {
        return $this->wait(Kind::Wait, $token, $token, 1, $timeout);
    }

    /**
     * Generate a deterministic token scoped to this run.
     */
    public function newToken(): string
    {
        $name = (string) ++$this->tokens;

        if ($recorded = $this->reach(Kind::Token, $name)) {
            return json_decode($recorded->output, true, flags: JSON_THROW_ON_ERROR);
        }

        $token = static::tokenFor($this->id, $this->tokens);
        $now = $this->currentTime();

        $this->record(new Entry(
            kind: Kind::Token,
            name: $name,
            status: Status::Completed,
            output: json_encode($token, JSON_THROW_ON_ERROR),
            startedAt: $now,
            finishedAt: $now,
        ));

        return $token;
    }

    /**
     * Get the token that the given run's numbered "newToken" call generates.
     *
     * The token is signed with the application key so it cannot be guessed from the run ID.
     */
    public static function tokenFor(string $id, int $number): string
    {
        $key = (string) ContainerInstance::getInstance()->make('config')->get('app.key');

        return "{$id}.{$number}.".substr(hash_hmac('sha256', "{$id}.{$number}", $key), 0, 16);
    }

    /**
     * Wait for the given numbered value of a token.
     *
     * @return array{0: mixed, 1: bool}
     *
     * @internal
     */
    public function wait(Kind $kind, string $name, string $token, int $number, DateTimeInterface|DateInterval|int|null $timeout): array
    {
        $recorded = $this->reach($kind, $name);

        if ($recorded !== null && $recorded->status === Status::Completed) {
            $received = $recorded->output !== null && $recorded->output !== '';

            return [$received ? json_decode($recorded->output, true) : null, $received];
        }

        $now = $this->currentTime();

        $entry = new Entry(
            kind: $kind,
            name: $name,
            status: Status::Pending,
            startedAt: $now,
            wakeAt: $timeout === null ? null : $this->timeFrom($timeout, $now),
        );

        if ($recorded !== null) {
            $entry->startedAt = $recorded->startedAt;
            $entry->wakeAt = $recorded->wakeAt;
        } else {
            $this->record($entry);
        }

        $raw = $this->store->wait($this->id, $this->lease, $token, $number, $entry->wakeAt);
        $received = $raw !== null;

        if (! $received && ($entry->wakeAt === null || $entry->wakeAt > $now)) {
            $this->suspend($entry->wakeAt);
        }

        $entry->status = Status::Completed;
        $entry->output = $received ? $raw : '';
        $entry->finishedAt = $this->currentTime();

        $this->record($entry);

        return [$received ? json_decode((string) $raw, true) : null, $received];
    }

    /**
     * Run a step and return its JSON-encoded output.
     *
     * @param  array<int, int>|int|null  $backoff
     *
     * @throws \Illuminate\Workflow\Exceptions\StepFailedException
     */
    protected function executeStep(string $name, callable $callback, ?int $tries, array|int|null $backoff, ?int $timeout, bool $discard = false): string
    {
        $tries = max(1, $tries ?? $this->definition->tries);
        $backoff = $backoff === null ? $this->definition->backoff : array_values((array) $backoff);
        $timeout ??= $this->definition->timeout;

        $recorded = $this->reach(Kind::Step, $name);

        $tried = 0;
        $startedAt = $this->currentTime();

        if ($recorded !== null) {
            if ($recorded->status === Status::Completed) {
                return $recorded->output ?? '';
            }

            if ($recorded->status === Status::Failed) {
                throw $this->stepFailed($name, (string) $recorded->error);
            }

            if ($recorded->wakeAt !== null && $recorded->wakeAt > $startedAt) {
                $this->suspend($recorded->wakeAt);
            }

            $tried = $recorded->tries;
            $startedAt = $recorded->startedAt ?? $startedAt;
        }

        $entry = new Entry(
            kind: Kind::Step,
            name: $name,
            status: Status::Completed,
            tries: $tried + 1,
            startedAt: $startedAt,
        );

        if (array_key_exists($name, $this->replacements)) {
            [$output, $failure] = [$this->replacements[$name], null];

            $entry->tries = $tried;
        } elseif ($recorded !== null && $recorded->status === Status::Pending && $recorded->wakeAt === null && $tried >= $tries) {
            [$output, $failure] = [null, new FailStepException(new WorkflowException(
                "Step [{$name}] was interrupted on its final attempt, because its worker stopped or its lease expired. If the step takes longer than the store's lease, raise the lease or give the step a timeout.{$this->previousError($recorded)}"
            ))];

            $entry->tries = $tried;
        } else {
            $this->beginAttempt($entry, $timeout, $recorded?->error);

            [$output, $failure] = $this->attempt($name, $entry->tries, $timeout, $callback, $discard);
        }

        if ($failure === null) {
            $entry->output = $output;
            $entry->finishedAt = $this->currentTime();

            $this->record($entry);

            return $output;
        }

        $entry->error = $failure->getMessage();

        if ($failure instanceof FailStepException || $entry->tries >= $tries) {
            $entry->status = Status::Failed;
            $entry->finishedAt = $this->currentTime();

            $this->record($entry);

            throw $this->stepFailed($name, (string) $entry->error, $failure);
        }

        $entry->status = Status::Pending;
        $entry->wakeAt = $this->nextAttemptAt($failure, $backoff, $entry->tries);

        $this->record($entry);

        $this->suspend($entry->wakeAt);
    }

    /**
     * Record that an attempt has begun and extend the lease to cover it.
     */
    protected function beginAttempt(Entry $entry, ?int $timeout, ?string $error): void
    {
        $this->store->renew($this->id, $this->lease, $this->leaseSeconds + max(0, $timeout ?? 0));

        $this->record(new Entry(
            kind: Kind::Step,
            name: $entry->name,
            status: Status::Pending,
            tries: $entry->tries,
            error: $error,
            startedAt: $entry->startedAt,
        ));
    }

    /**
     * Get the previous error of a recorded entry as a sentence suffix.
     */
    protected function previousError(Entry $entry): string
    {
        return ($entry->error ?? '') === '' ? '' : " Last error: {$entry->error}";
    }

    /**
     * Attempt the step's callback once.
     *
     * @return array{0: string|null, 1: \Throwable|null}
     */
    protected function attempt(string $name, int $number, ?int $timeout, callable $callback, bool $discard = false): array
    {
        $started = microtime(true);

        $this->activeStep = $name;

        try {
            $value = $this->container->call($callback, [
                Attempt::class => new Attempt($this->id, $name, $number),
            ]);
        } catch (WorkflowSuspended|LeaseLostException $e) {
            throw $e;
        } catch (Throwable $e) {
            return [null, $e];
        } finally {
            $this->activeStep = null;
        }

        if ($timeout !== null && $timeout > 0 && (microtime(true) - $started) > $timeout) {
            return [null, new StepTimedOutException($name, $timeout)];
        }

        if ($discard) {
            $value = null;
        }

        try {
            return [json_encode($value, JSON_THROW_ON_ERROR), null];
        } catch (Throwable $e) {
            return [null, new FailStepException(new WorkflowException(
                "Unable to encode the output of step [{$name}] as JSON: {$e->getMessage()}", previous: $e
            ))];
        }
    }

    /**
     * Determine when a failed step should next be attempted.
     *
     * @param  array<int, int>  $backoff
     */
    protected function nextAttemptAt(Throwable $failure, array $backoff, int $tries): DateTimeInterface
    {
        if ($failure instanceof ReleaseStepException) {
            return $failure->availableAt;
        }

        if ($backoff === []) {
            return $this->currentTime();
        }

        return $this->timeFrom($backoff[min($tries - 1, count($backoff) - 1)]);
    }

    /**
     * Record or complete a sleep.
     */
    protected function performSleep(DateTimeInterface|DateInterval|int $duration, ?string $name): void
    {
        if ($name === null || $name === '') {
            $name = 'sleep '.(++$this->sleeps);
        }

        $recorded = $this->reach(Kind::Sleep, $name);

        if ($recorded !== null && $recorded->status === Status::Completed) {
            return;
        }

        $now = $this->currentTime();

        $entry = new Entry(
            kind: Kind::Sleep,
            name: $name,
            status: Status::Pending,
            startedAt: $now,
            wakeAt: $this->timeFrom($duration, $now),
        );

        if ($recorded !== null) {
            $entry->startedAt = $recorded->startedAt;
            $entry->wakeAt = $recorded->wakeAt;
        } else {
            $this->record($entry);
        }

        if ($entry->wakeAt !== null && $entry->wakeAt > $now) {
            $this->suspend($entry->wakeAt);
        }

        $entry->status = Status::Completed;
        $entry->finishedAt = $this->currentTime();

        $this->record($entry);
    }

    /**
     * Mark an operation as reached and return what the journal holds for it.
     *
     * @throws \Illuminate\Workflow\Exceptions\DuplicateOperationException
     */
    protected function reach(Kind $kind, string $name): ?Entry
    {
        if ($this->activeStep !== null) {
            throw new FailStepException(new WorkflowException(
                "Cannot start {$kind->value} [{$name}] inside step [{$this->activeStep}]. Move the operation outside the step callback."
            ));
        }

        if ($this->suspension !== null) {
            throw $this->suspension;
        }

        $key = $this->entryKey($kind, $name);

        if (isset($this->reached[$key])) {
            throw new DuplicateOperationException($this->definition->name, $kind, $name);
        }

        $this->reached[$key] = true;

        return $this->journal[$key] ?? null;
    }

    /**
     * Create a step failure exception for this run.
     */
    protected function stepFailed(string $step, string $error, ?Throwable $previous = null): StepFailedException
    {
        if ($previous instanceof FailStepException) {
            $previous = $previous->getPrevious();
        }

        return new StepFailedException($this->id, $this->definition->name, $step, $error, $previous);
    }

    /**
     * Persist a journal entry.
     */
    protected function record(Entry $entry): void
    {
        $this->store->record($this->id, $this->lease, $entry);

        $this->journal[$this->entryKey($entry->kind, $entry->name)] = $entry;
    }

    /**
     * Suspend the run until the given time, or until a value is resumed when null.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     */
    protected function suspend(?DateTimeInterface $wakeAt): never
    {
        throw $this->suspension = new WorkflowSuspended($wakeAt);
    }

    /**
     * Get the suspension that ended this advance, even if the workflow caught it.
     *
     * @internal
     */
    public function suspension(): ?WorkflowSuspended
    {
        return $this->suspension;
    }

    /**
     * Get a journal entry by kind and name.
     *
     * @internal
     */
    public function journalEntry(Kind $kind, string $name): ?Entry
    {
        return $this->journal[$this->entryKey($kind, $name)] ?? null;
    }

    /**
     * Build a journal key for a kind and name.
     */
    protected function entryKey(Kind $kind, string $name): string
    {
        return $kind->value.':'.$name;
    }
}
