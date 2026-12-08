<?php

namespace Illuminate\Workflow;

abstract class Workflow
{
    /**
     * Execute the durable workflow.
     *
     * @return mixed
     */
    abstract public function handle(Run $run);

    /**
     * Get the registered workflow name.
     */
    public function workflowName(): string
    {
        return static::class;
    }

    /**
     * Get the workflow's default options.
     */
    public function workflowOptions(): WorkflowOptions
    {
        return new WorkflowOptions;
    }

    /**
     * Handle a permanent workflow failure.
     */
    public function failed(\Throwable $e): void
    {
        //
    }
}
