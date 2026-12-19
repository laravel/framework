<?php

namespace Illuminate\Workflow;

use DateTimeInterface;

/**
 * @internal
 */
class AdvanceResult
{
    /**
     * Create a scheduling decision for the next advance.
     */
    public function __construct(
        public readonly ?RunRecord $record = null,
        public readonly ?DateTimeInterface $wakeAt = null,
        public readonly bool $held = false,
    ) {
    }
}
