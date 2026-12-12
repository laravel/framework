<?php

namespace Illuminate\Workflow\Exceptions;

use Illuminate\Workflow\Kind;

class DuplicateOperationException extends WorkflowException
{
    /**
     * Create a new duplicate operation exception.
     */
    public function __construct(
        public string $workflow,
        public Kind $kind,
        public string $name,
    ) {
        parent::__construct(match ($kind) {
            Kind::Step => "Step [{$name}] was reached more than once in workflow [{$workflow}]. Each step must have a unique name.",
            Kind::Sleep => "Sleep [{$name}] was reached more than once in workflow [{$workflow}]. Each sleep must have a unique name.",
            Kind::Wait => "Token [{$name}] was waited for more than once in workflow [{$workflow}]. Each wait must use a unique token.",
            Kind::Inbox => "Inbox read [{$name}] was reached more than once in workflow [{$workflow}].",
        });
    }
}
