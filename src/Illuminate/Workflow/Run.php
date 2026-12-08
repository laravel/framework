<?php

namespace Illuminate\Workflow;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Exceptions\FatalException;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\RetryAfterException;
use Illuminate\Workflow\Exceptions\StepFailedException;
use Illuminate\Workflow\Exceptions\TokenOwnedException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Exceptions\WorkflowSuspended;
use Throwable;

class Run
{
    /**
     * The maximum number of inbox reads per run.
     */
    public const INBOX_READS = 1000;

    /**
     * The currently executing step attempt, if any.
     */
    protected static ?Attempt $currentAttempt = null;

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
     * The run attributes.
     *
     * @var array<string, string>
     */
    protected array $attributes = [];

    /**
     * Step output replacements keyed by step name (for testing).
     *
     * @var array<string, string>
     */
    protected array $replacements = [];

    /**
     * Counters for unnamed sleeps and generated tokens.
     */
    protected int $sleeps = 0;

    protected int $tokens = 0;

    /**
     * Create a new run advance instance.
     *
     * @param  array<\Illuminate\Workflow\Entry>  $entries
     * @param  array<string, string>  $attributes
     * @param  array<string, string>  $replacements
     */
    public function __construct(
        protected string $id,
        protected string $lease,
        protected string $workflow,
        protected DateTimeInterface $startedAt,
        protected Store $store,
        array $entries = [],
        array $attributes = [],
        array $replacements = [],
    ) {
        foreach ($entries as $entry) {
            $this->journal[$this->entryKey($entry->kind, $entry->name)] = $entry;
        }

        $this->attributes = $attributes;
        $this->replacements = $replacements;
    }

    /**
     * Get the currently executing step attempt.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public static function currentAttempt(): Attempt
    {
        if (static::$currentAttempt === null) {
            throw new WorkflowException(
                'Signals::currentStep needs to be called inside a step callback.'
            );
        }

        return static::$currentAttempt;
    }

    /**
     * Get the run ID.
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Get the timestamp when the run started.
     */
    public function startedAt(): DateTimeInterface
    {
        return $this->startedAt;
    }

    /**
     * Get a copy of the run's attributes.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->attributes;
    }

    /**
     * Set a label on the run.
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
     * Execute work once and record its return value under name.
     *
     * @param  callable(): mixed  $callback
     *
     * @throws \Illuminate\Workflow\Exceptions\StepFailedException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    public function step(string $name, callable $callback, ?StepOptions $options = null): mixed
    {
        $output = $this->executeStep($name, $callback, $options);

        if ($output === null || $output === '') {
            return null;
        }

        return json_decode($output, true);
    }

    /**
     * Run work once like step() for a callback that returns no value.
     *
     * @param  callable(): void  $callback
     *
     * @throws \Illuminate\Workflow\Exceptions\StepFailedException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    public function do(string $name, callable $callback, ?StepOptions $options = null): void
    {
        $this->executeStep($name, function () use ($callback) {
            $callback();

            return null;
        }, $options);
    }

    /**
     * Suspend the run for the given number of seconds.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    public function sleep(int $seconds, ?string $name = null): void
    {
        $this->performSleep($this->now()->modify("+{$seconds} seconds"), $name);
    }

    /**
     * Suspend the run until the given time.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    public function sleepUntil(DateTimeInterface $until, ?string $name = null): void
    {
        $this->performSleep($until, $name);
    }

    /**
     * Suspend the run until a resume value arrives for the token.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public function waitFor(string $token): mixed
    {
        [$value, $ok] = $this->wait(Kind::Wait, $token, $token, 1, false, 0);

        if (! $ok) {
            throw new WorkflowException(
                "The wait for [{$token}] of the workflow {$this->workflow} has no timeout, but timed out: give it the timeout it had, with waitWithin."
            );
        }

        return $value;
    }

    /**
     * Wait for a token value, timing out after the given number of seconds.
     *
     * @return array{0: mixed, 1: bool}
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public function waitWithin(string $token, int $timeoutSeconds): array
    {
        return $this->wait(Kind::Wait, $token, $token, 1, true, $timeoutSeconds);
    }

    /**
     * Generate a deterministic token scoped to this run.
     */
    public function newToken(): string
    {
        $this->tokens++;

        return "{$this->id}.{$this->tokens}";
    }

    /**
     * Wait for the number-th value of a token and decode it.
     *
     * @return array{0: mixed, 1: bool}
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public function wait(Kind $kind, string $name, string $token, int $number, bool $timed, int $timeoutSeconds): array
    {
        [$recorded, $found] = $this->reach($kind, $name);

        if ($found && $recorded->status === Status::Completed) {
            $ok = $recorded->output !== null && $recorded->output !== '';

            return [$ok ? json_decode($recorded->output, true) : null, $ok];
        }

        $now = $this->now();
        $entry = new Entry(
            kind: $kind,
            name: $name,
            status: Status::Pending,
            startedAt: $now,
            wakeAt: $timed ? $now->modify('+'.max($timeoutSeconds, 0).' seconds') : null,
        );

        if ($found) {
            $entry->startedAt = $recorded->startedAt;
            $entry->wakeAt = $recorded->wakeAt;
        } else {
            $this->record($entry);
        }

        try {
            [$raw, $ok] = $this->store->wait($this->id, $this->lease, $token, $number);
        } catch (TokenOwnedException $e) {
            throw new WorkflowException(
                "The workflow {$this->workflow} waits for the token [{$token}], which the unfinished run [{$e->owner}] owns: give each run its own token, such as one with the record's ID.",
                previous: $e,
            );
        }

        if (! $ok) {
            if ($entry->wakeAt === null || $entry->wakeAt > $this->now()) {
                $this->suspend($entry->wakeAt);
            }

            $this->store->stopWaiting($this->id, $this->lease, $token);
        }

        $entry->status = Status::Completed;
        $entry->output = $ok ? $raw : '';
        $entry->finishedAt = $this->now();
        $this->record($entry);

        return [$ok ? json_decode((string) $raw, true) : null, $ok];
    }

    /**
     * Run a step and return its JSON-encoded output.
     *
     * @param  callable(): mixed  $callback
     *
     * @throws \Illuminate\Workflow\Exceptions\StepFailedException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    protected function executeStep(string $name, callable $callback, ?StepOptions $options = null): string
    {
        $options ??= new StepOptions;
        [$recorded, $found] = $this->reach(Kind::Step, $name);

        $tried = 0;
        $startedAt = $this->now();

        if ($found) {
            if ($recorded->status === Status::Completed) {
                return $recorded->output !== null && $recorded->output !== ''
                    ? $recorded->output
                    : 'null';
            }

            if ($recorded->status === Status::Failed) {
                throw new StepFailedException($name, (string) $recorded->error);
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

        $failure = null;
        $output = null;

        if (isset($this->replacements[$name])) {
            $output = $this->replacements[$name];
            $entry->tries = $tried;
        } else {
            [$output, $failure] = $this->attempt($name, $entry->tries, $options->timeout, $callback);
        }

        if ($failure === null) {
            $entry->output = $output;
            $entry->finishedAt = $this->now();
            $this->record($entry);

            return $output;
        }

        $entry->error = $failure->getMessage();

        if ($failure instanceof FatalException || $entry->tries >= $options->tries) {
            $entry->status = Status::Failed;
            $entry->finishedAt = $this->now();
            $this->record($entry);

            throw new StepFailedException($name, (string) $entry->error);
        }

        $entry->status = Status::Pending;
        $entry->wakeAt = $this->nextTry($failure, $options->backoff, $entry->tries, $this->now());
        $this->record($entry);
        $this->suspend($entry->wakeAt);

        return 'null';
    }

    /**
     * Try a step's callback once and return its JSON output.
     *
     * @param  callable(): mixed  $callback
     * @return array{0: ?string, 1: ?\Throwable}
     */
    protected function attempt(string $name, int $number, ?int $timeout, callable $callback): array
    {
        $previous = static::$currentAttempt;
        static::$currentAttempt = new Attempt(
            key: "{$this->id}:{$name}",
            step: $name,
            number: $number,
        );

        $started = microtime(true);

        try {
            $value = $callback();

            if ($timeout !== null && $timeout > 0 && (microtime(true) - $started) > $timeout) {
                return [null, new WorkflowException(
                    "The step ran longer than its timeout of {$timeout} seconds."
                )];
            }

            try {
                $encoded = json_encode($value, JSON_THROW_ON_ERROR);
            } catch (Throwable $e) {
                return [null, new FatalException(
                    new WorkflowException('The step returned a value that doesn\'t encode as JSON: '.$e->getMessage(), previous: $e)
                )];
            }

            return [$encoded, null];
        } catch (FatalException|RetryAfterException $e) {
            return [null, $e];
        } catch (WorkflowSuspended|LeaseLostException $e) {
            throw $e;
        } catch (Throwable $e) {
            return [null, $e];
        } finally {
            static::$currentAttempt = $previous;
        }
    }

    /**
     * Determine when a failed step should be tried again.
     *
     * @param  array<int, int>  $backoff
     */
    protected function nextTry(Throwable $failure, array $backoff, int $tries, DateTimeInterface $now): DateTimeInterface
    {
        if ($failure instanceof RetryAfterException) {
            if ($failure->at !== null) {
                return $failure->at instanceof DateTimeImmutable
                    ? $failure->at
                    : DateTimeImmutable::createFromInterface($failure->at);
            }

            $seconds = $failure->afterSeconds ?? 0;

            return DateTimeImmutable::createFromInterface($now)->modify("+{$seconds} seconds");
        }

        if ($backoff === []) {
            return DateTimeImmutable::createFromInterface($now);
        }

        $index = min($tries - 1, count($backoff) - 1);
        $seconds = $backoff[$index];

        return DateTimeImmutable::createFromInterface($now)->modify("+{$seconds} seconds");
    }

    /**
     * Record or complete a sleep until the given time.
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    protected function performSleep(DateTimeInterface $until, ?string $name): void
    {
        if ($name === null || $name === '') {
            $this->sleeps++;
            $name = "sleep {$this->sleeps}";
        }

        [$recorded, $found] = $this->reach(Kind::Sleep, $name);

        if ($found && $recorded->status === Status::Completed) {
            return;
        }

        $now = $this->now();
        $entry = new Entry(
            kind: Kind::Sleep,
            name: $name,
            status: Status::Pending,
            startedAt: $now,
            wakeAt: $until,
        );

        if ($found) {
            $entry->startedAt = $recorded->startedAt;
            $entry->wakeAt = $recorded->wakeAt;
        } else {
            $this->record($entry);
        }

        if ($entry->wakeAt !== null && $entry->wakeAt > $now) {
            $this->suspend($entry->wakeAt);
        }

        $entry->status = Status::Completed;
        $entry->finishedAt = $this->now();
        $this->record($entry);
    }

    /**
     * Check an operation's name and return what the journal holds for it.
     *
     * @return array{0: ?\Illuminate\Workflow\Entry, 1: bool}
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    protected function reach(Kind $kind, string $name): array
    {
        $key = $this->entryKey($kind, $name);

        if (isset($this->reached[$key])) {
            $what = match ($kind) {
                Kind::Step => "the step [{$name}] runs twice: give each step its own name",
                Kind::Sleep => "the sleep [{$name}] is reached twice: give each sleep its own name",
                Kind::Wait => "the token [{$name}] is waited for twice: give each wait its own token",
                Kind::Inbox => "the inbox read [{$name}] is reached twice: read each token's inbox once",
            };

            throw new WorkflowException("The workflow {$this->workflow} {$what}");
        }

        $this->reached[$key] = true;

        if (isset($this->journal[$key])) {
            return [$this->journal[$key], true];
        }

        return [null, false];
    }

    /**
     * Persist a journal entry through the store.
     *
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     */
    protected function record(Entry $entry): void
    {
        $this->store->record($this->id, $this->lease, $entry);
        $this->journal[$this->entryKey($entry->kind, $entry->name)] = $entry;
    }

    /**
     * Suspend the run until wakeAt (or until a resume when null).
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     */
    protected function suspend(?DateTimeInterface $wakeAt): never
    {
        throw new WorkflowSuspended($wakeAt);
    }

    /**
     * Get the current time for journal entries.
     */
    protected function now(): DateTimeImmutable
    {
        return new DateTimeImmutable;
    }

    /**
     * Get a journal entry by kind and name, if present.
     */
    public function journalEntry(Kind $kind, string $name): ?Entry
    {
        return $this->journal[$this->entryKey($kind, $name)] ?? null;
    }

    /**
     * Build a journal map key for a kind and name.
     */
    protected function entryKey(Kind $kind, string $name): string
    {
        return $kind->value.':'.$name;
    }
}
