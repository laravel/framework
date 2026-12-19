<?php

namespace Illuminate\Workflow\Exceptions;

class InvalidWorkflowException extends WorkflowException
{
    /**
     * Create a new invalid workflow exception.
     */
    public function __construct(public string $workflow, string $message = '')
    {
        parent::__construct($message ?: "Workflow [{$workflow}] could not be resolved.");
    }

    /**
     * Create an exception for a name that has more than one workflow class.
     *
     * @param  class-string  $existing
     * @param  class-string  $class
     */
    public static function duplicateName(string $workflow, string $existing, string $class): static
    {
        return new static($workflow, "Workflow name [{$workflow}] is used by both [{$existing}] and [{$class}].");
    }

    /**
     * Create an exception for a class that is not a workflow.
     */
    public static function notAWorkflow(string $class): static
    {
        return new static($class, "Class [{$class}] must extend [Illuminate\\Workflow\\Workflow].");
    }
}
