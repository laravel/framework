<?php

namespace Illuminate\Workflow;

class Claim
{
    /**
     * Create a new claim result.
     *
     * @param  iterable<\Illuminate\Workflow\Entry>  $entries
     */
    public function __construct(
        public ClaimState $state,
        public ?RunRecord $run = null,
        public iterable $entries = [],
        public ?string $lease = null,
    ) {
    }
}
