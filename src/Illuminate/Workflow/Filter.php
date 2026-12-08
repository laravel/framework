<?php

namespace Illuminate\Workflow;

class Filter
{
    /**
     * Create a new run list filter.
     *
     * @param  array<string, string>  $attributes
     */
    public function __construct(
        public ?Status $status = null,
        public ?string $workflow = null,
        public array $attributes = [],
        public ?int $limit = null,
    ) {
    }

    /**
     * Determine whether the given run matches this filter.
     */
    public function matches(RunRecord $run): bool
    {
        if ($this->status !== null && $run->status !== $this->status) {
            return false;
        }

        if ($this->workflow !== null && $run->workflow !== $this->workflow) {
            return false;
        }

        foreach ($this->attributes as $name => $value) {
            if (($run->attributes[$name] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }
}
