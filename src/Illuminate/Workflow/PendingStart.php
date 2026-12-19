<?php

namespace Illuminate\Workflow;

use DateInterval;
use DateTimeInterface;
use Illuminate\Container\Container;
use Illuminate\Workflow\Contracts\Dispatcher;
use Illuminate\Workflow\Testing\TestRun;

class PendingStart
{
    /**
     * The queue connection for the run's advance jobs.
     */
    public ?string $connection = null;

    /**
     * The queue for the run's advance jobs.
     */
    public ?string $queue = null;

    /**
     * The delay before the run's first advance.
     */
    public DateTimeInterface|DateInterval|int|null $delay = null;

    /**
     * The run's initial attributes.
     *
     * @var array<string, string>
     */
    public array $attributes = [];

    /**
     * The tokens claimed by the run when it starts.
     *
     * @var array<int, string>
     */
    public array $tokens = [];

    /**
     * Whether to purge the run's payload data when it completes or is cancelled.
     */
    public ?bool $purge = null;

    /**
     * Create a new pending start instance.
     */
    public function __construct(
        protected Dispatcher $dispatcher,
    ) {
    }

    /**
     * Set the queue connection for the run's advance jobs.
     *
     * @return $this
     */
    public function onConnection(?string $connection): static
    {
        $this->connection = $connection;

        return $this;
    }

    /**
     * Set the queue for the run's advance jobs.
     *
     * @return $this
     */
    public function onQueue(?string $queue): static
    {
        $this->queue = $queue;

        return $this;
    }

    /**
     * Delay the run's first advance.
     *
     * @return $this
     */
    public function delay(DateTimeInterface|DateInterval|int|null $delay): static
    {
        $this->delay = $delay;

        return $this;
    }

    /**
     * Set an attribute on the run.
     *
     * @return $this
     */
    public function attribute(string $name, string $value): static
    {
        $this->attributes[$name] = $value;

        return $this;
    }

    /**
     * Set attributes on the run.
     *
     * @param  array<string, string>  $attributes
     * @return $this
     */
    public function withAttributes(array $attributes): static
    {
        $this->attributes = array_merge($this->attributes, $attributes);

        return $this;
    }

    /**
     * Purge the run's payload data when it completes or is cancelled. Failed runs keep it so they may be retried.
     *
     * @return $this
     */
    public function purgeWhenFinished(bool $purge = true): static
    {
        $this->purge = $purge;

        return $this;
    }

    /**
     * Claim ownership of a token when the run starts.
     *
     * @return $this
     */
    public function claimToken(string $token): static
    {
        $this->tokens[] = $token;

        return $this;
    }

    /**
     * Start a new run of the workflow.
     */
    public function start(Workflow $workflow): string
    {
        return $this->dispatcher->dispatchStart($this, $workflow);
    }

    /**
     * Start a run of the workflow unless an unfinished run already holds the key.
     */
    public function startOnce(string $key, Workflow $workflow): Started
    {
        return $this->dispatcher->dispatchStartOnce($this, $key, $workflow);
    }

    /**
     * Run the workflow with these options against an in-memory store for testing.
     *
     * @param  array<string, mixed>  $steps  Fake step outputs keyed by step name.
     */
    public function test(Workflow $workflow, array $steps = []): TestRun
    {
        return Container::getInstance()->make(WorkflowManager::class)->test($workflow, $steps, $this);
    }
}
