<?php

namespace Illuminate\Workflow;

use DateTimeInterface;

class NewRun
{
    /**
     * Create a new run payload for persistence.
     *
     * @param  array<string, string>  $attributes
     * @param  array<int, string>  $tokens
     */
    public function __construct(
        public string $id,
        public string $workflow,
        public string $input,
        public string $context,
        public string $connection,
        public string $queue,
        public DateTimeInterface $createdAt,
        public DateTimeInterface $wakeAt,
        public array $attributes = [],
        public ?string $unique = null,
        public bool $purge = false,
        public array $tokens = [],
    ) {
    }
}
