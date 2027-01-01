<?php

namespace Illuminate\Support\Testing\Fakes;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\ForwardsCalls;
use Illuminate\Support\Traits\ReflectsClosures;
use Illuminate\Workflow\Contracts\Dispatcher;
use Illuminate\Workflow\PendingStart;
use Illuminate\Workflow\Resumed;
use Illuminate\Workflow\Started;
use Illuminate\Workflow\StartOutcome;
use Illuminate\Workflow\Workflow;
use Illuminate\Workflow\WorkflowManager;
use PHPUnit\Framework\Assert as PHPUnit;

/**
 * @mixin \Illuminate\Workflow\WorkflowManager
 */
class WorkflowFake implements Dispatcher, Fake
{
    use ForwardsCalls, ReflectsClosures;

    /**
     * The workflow classes that should be intercepted instead of started.
     *
     * @var array<int, class-string>
     */
    protected array $workflowsToFake = [];

    /**
     * The workflow classes that should be started instead of intercepted.
     *
     * @var array<int, class-string>
     */
    protected array $workflowsToStart = [];

    /**
     * The intercepted starts, keyed by workflow class.
     *
     * @var array<class-string, array<int, array{id: string, workflow: \Illuminate\Workflow\Workflow, pending: \Illuminate\Workflow\PendingStart, key: string|null}>>
     */
    protected array $started = [];

    /**
     * The intercepted resume values, keyed by token.
     *
     * @var array<string, array<int, mixed>>
     */
    protected array $resumed = [];

    /**
     * The IDs of the runs that were cancelled.
     *
     * @var array<int, string>
     */
    protected array $cancelled = [];

    /**
     * Create a new workflow fake instance.
     *
     * @param  array<int, class-string>|class-string  $workflowsToFake
     */
    public function __construct(
        public WorkflowManager $manager,
        array|string $workflowsToFake = [],
    ) {
        $this->workflowsToFake = Arr::wrap($workflowsToFake);
    }

    /**
     * Specify the workflows that should be started instead of faked.
     *
     * @param  array<int, class-string>|class-string  $workflowsToStart
     * @return $this
     */
    public function except(array|string $workflowsToStart): static
    {
        $this->workflowsToStart = array_merge($this->workflowsToStart, Arr::wrap($workflowsToStart));

        return $this;
    }

    /**
     * Assert that a workflow was started based on a truth-test callback.
     *
     * @param  class-string|\Closure  $workflow
     * @param  callable|int|null  $callback
     */
    public function assertStarted(string|Closure $workflow, callable|int|null $callback = null): void
    {
        if ($workflow instanceof Closure) {
            [$workflow, $callback] = [$this->firstClosureParameterType($workflow), $workflow];
        }

        if (is_int($callback)) {
            $this->assertStartedTimes($workflow, $callback);

            return;
        }

        PHPUnit::assertTrue(
            $this->started($workflow, $callback)->count() > 0,
            "The expected [{$workflow}] workflow was not started."
        );
    }

    /**
     * Assert that a workflow was started a number of times.
     *
     * @param  class-string  $workflow
     */
    public function assertStartedTimes(string $workflow, int $times = 1): void
    {
        $count = $this->started($workflow)->count();

        PHPUnit::assertSame(
            $times, $count,
            "The expected [{$workflow}] workflow was started {$count} times instead of {$times} times."
        );
    }

    /**
     * Determine if a workflow was started based on a truth-test callback.
     *
     * @param  class-string|\Closure  $workflow
     */
    public function assertNotStarted(string|Closure $workflow, ?callable $callback = null): void
    {
        if ($workflow instanceof Closure) {
            [$workflow, $callback] = [$this->firstClosureParameterType($workflow), $workflow];
        }

        PHPUnit::assertCount(
            0, $this->started($workflow, $callback),
            "The unexpected [{$workflow}] workflow was started."
        );
    }

    /**
     * Assert that no workflows were started.
     */
    public function assertNothingStarted(): void
    {
        $started = implode(', ', array_keys($this->started));

        PHPUnit::assertEmpty($this->started, "The following workflows were started unexpectedly: [{$started}].");
    }

    /**
     * Assert that a value was resumed for the token.
     */
    public function assertResumed(string $token, mixed $value = null): void
    {
        PHPUnit::assertArrayHasKey($token, $this->resumed, "No value was resumed for token [{$token}].");

        if (func_num_args() < 2) {
            return;
        }

        $matches = array_filter(
            $this->resumed[$token],
            fn ($resumed) => $value instanceof Closure ? $value($resumed) : $resumed === $value,
        );

        PHPUnit::assertNotEmpty($matches, "The expected value was not resumed for token [{$token}].");
    }

    /**
     * Assert that no value was resumed for the token.
     */
    public function assertNotResumed(string $token): void
    {
        PHPUnit::assertArrayNotHasKey($token, $this->resumed, "A value was unexpectedly resumed for token [{$token}].");
    }

    /**
     * Assert that no values were resumed.
     */
    public function assertNothingResumed(): void
    {
        $tokens = implode(', ', array_keys($this->resumed));

        PHPUnit::assertEmpty($this->resumed, "Values were unexpectedly resumed for the following tokens: [{$tokens}].");
    }

    /**
     * Assert that the run was cancelled.
     */
    public function assertCancelled(string $id): void
    {
        PHPUnit::assertContains($id, $this->cancelled, "Workflow run [{$id}] was not cancelled.");
    }

    /**
     * Get all of the started workflows matching a truth-test callback.
     *
     * @param  class-string  $workflow
     * @return \Illuminate\Support\Collection<int, \Illuminate\Workflow\Workflow>
     */
    public function started(string $workflow, ?callable $callback = null): Collection
    {
        $callback ??= fn () => true;

        return (new Collection($this->started[$workflow] ?? []))
            ->filter(fn ($start) => $callback($start['workflow'], $start['pending'], $start['key']))
            ->map(fn ($start) => $start['workflow'])
            ->values();
    }

    /**
     * Determine if the given workflow has been started.
     *
     * @param  class-string  $workflow
     */
    public function hasStarted(string $workflow): bool
    {
        return isset($this->started[$workflow]);
    }

    /**
     * Get the fake for the given store.
     *
     * @param  \UnitEnum|string|null  $name
     * @return $this
     */
    public function store($name = null): static
    {
        return $this;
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
     * {@inheritdoc}
     */
    public function dispatchStart(PendingStart $pending, Workflow $workflow): string
    {
        if (! $this->shouldFake($workflow)) {
            return $this->manager->store()->dispatchStart($pending, $workflow);
        }

        return $this->record($pending, $workflow, null);
    }

    /**
     * {@inheritdoc}
     */
    public function dispatchStartOnce(PendingStart $pending, string $key, Workflow $workflow): Started
    {
        if (! $this->shouldFake($workflow)) {
            return $this->manager->store()->dispatchStartOnce($pending, $key, $workflow);
        }

        foreach ($this->started as $starts) {
            foreach ($starts as $start) {
                if ($start['key'] === $key) {
                    return new Started($start['id'], StartOutcome::Existing);
                }
            }
        }

        return new Started($this->record($pending, $workflow, $key), StartOutcome::New);
    }

    /**
     * Record a value resumed for the token.
     */
    public function resume(string $token, mixed $value): Resumed
    {
        $this->resumed[$token][] = $value;

        return $this->isPartial()
            ? $this->manager->store()->resume($token, $value)
            : Resumed::Delivered;
    }

    /**
     * Record that the run was cancelled.
     */
    public function cancel(string $id, string $reason = ''): bool
    {
        $this->cancelled[] = $id;

        return $this->isPartial()
            ? $this->manager->store()->cancel($id, $reason)
            : true;
    }

    /**
     * Create a new pending start.
     */
    public function newPendingStart(): PendingStart
    {
        return new PendingStart($this);
    }

    /**
     * Record an intercepted start and return its run ID.
     */
    protected function record(PendingStart $pending, Workflow $workflow, ?string $key): string
    {
        $this->started[$workflow::class][] = [
            'id' => $id = (string) Str::uuid7(),
            'workflow' => $workflow,
            'pending' => $pending,
            'key' => $key,
        ];

        return $id;
    }

    /**
     * Determine if the workflow should be faked instead of started.
     */
    protected function shouldFake(Workflow $workflow): bool
    {
        if (in_array($workflow::class, $this->workflowsToStart, true)) {
            return false;
        }

        return $this->workflowsToFake === [] || in_array($workflow::class, $this->workflowsToFake, true);
    }

    /**
     * Determine if only some workflows are being faked.
     */
    protected function isPartial(): bool
    {
        return $this->workflowsToFake !== [] || $this->workflowsToStart !== [];
    }

    /**
     * Handle dynamic method calls to the manager.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        if (in_array($method, ['onConnection', 'onQueue', 'delay', 'attribute', 'withAttributes', 'purgeWhenFinished', 'claimToken'])) {
            return $this->newPendingStart()->{$method}(...$parameters);
        }

        return $this->forwardCallTo($this->manager, $method, $parameters);
    }
}
