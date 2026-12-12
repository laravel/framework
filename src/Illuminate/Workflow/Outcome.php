<?php

namespace Illuminate\Workflow;

use DateTimeInterface;

class Outcome
{
    /**
     * Create a new advance outcome.
     */
    public function __construct(
        public Status $status,
        public ?DateTimeInterface $wakeAt = null,
        public ?string $output = null,
        public ?string $error = null,
        public ?string $context = null,
    ) {
    }
}
