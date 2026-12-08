<?php

namespace Illuminate\Workflow;

use DateTimeInterface;

class PendingStart
{
    /**
     * The queue connection for advance jobs.
     */
    public ?string $connection = null;

    /**
     * The queue name for advance jobs.
     */
    public ?string $queue = null;

    /**
     * Delay before the first advance, in seconds.
     */
    public int $delay = 0;

    /**
     * Absolute time for the first advance.
     */
    public ?DateTimeInterface $delayUntil = null;

    /**
     * Initial run attributes.
     *
     * @var array<string, string>
     */
    public array $attributes = [];

    /**
     * Tokens claimed from start.
     *
     * @var array<int, string>
     */
    public array $tokens = [];

    /**
     * Whether to purge payload data when the run ends.
     */
    public bool $purge = false;

    /**
     * Create a new pending start builder.
     */
    public function __construct(
        protected WorkflowManager $manager,
    ) {
    }

    /**
     * Set the queue connection for advance jobs.
     */
    public function onConnection(?string $connection): static
    {
        $this->connection = $connection;

        return $this;
    }

    /**
     * Set the queue name for advance jobs.
     */
    public function onQueue(?string $queue): static
    {
        $this->queue = $queue;

        return $this;
    }

    /**
     * Delay the first advance by the given number of seconds.
     */
    public function delay(int $seconds): static
    {
        $this->delay = $seconds;
        $this->delayUntil = null;

        return $this;
    }

    /**
     * Schedule the first advance at the given time.
     */
    public function delayUntil(DateTimeInterface $time): static
    {
        $this->delayUntil = $time;
        $this->delay = 0;

        return $this;
    }

    /**
     * Set an initial attribute label on the run.
     */
    public function attribute(string $name, string $value): static
    {
        $this->attributes[$name] = $value;

        return $this;
    }

    /**
     * Purge the run's payload data when it finishes.
     */
    public function purgeWhenFinished(): static
    {
        $this->purge = true;

        return $this;
    }

    /**
     * Claim ownership of a token from the run's start.
     */
    public function claimToken(string $token): static
    {
        $this->tokens[] = $token;

        return $this;
    }

    /**
     * Start a new run of the given workflow.
     */
    public function start(Workflow $workflow): string
    {
        return $this->manager->dispatchStart($this, $workflow);
    }

    /**
     * Start a run unless an unfinished run already holds the key.
     */
    public function startOnce(string $key, Workflow $workflow): Started
    {
        return $this->manager->dispatchStartOnce($this, $key, $workflow);
    }
}
