<?php

namespace Illuminate\Workflow;

class StepOptions
{
    /**
     * Create a new step options instance.
     *
     * @param  array<int, int>  $backoff  Backoff delays in seconds.
     */
    public function __construct(
        public int $tries = 3,
        public array $backoff = [10, 60],
        public ?int $timeout = null,
    ) {
        $this->tries = max(1, $tries);
    }

    /**
     * Set the maximum number of attempts.
     */
    public function tries(int $tries): static
    {
        $this->tries = max(1, $tries);

        return $this;
    }

    /**
     * Set the retry backoff delays in seconds.
     *
     * @param  int  ...$seconds
     */
    public function backoff(int ...$seconds): static
    {
        $this->backoff = $seconds;

        return $this;
    }

    /**
     * Set the per-attempt timeout in seconds.
     */
    public function timeout(?int $seconds): static
    {
        $this->timeout = $seconds;

        return $this;
    }
}
