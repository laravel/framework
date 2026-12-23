<?php

namespace Illuminate\Workflow;

use Closure;
use DateTimeInterface;
use Fiber;
use Illuminate\Database\DatabaseManager;
use Illuminate\Workflow\Exceptions\WorkflowException;
use WeakMap;
use WeakReference;

/**
 * The execution boundary for a single advance.
 *
 * @internal
 */
class WorkflowExecution
{
    /**
     * The Fiber running the workflow, without keeping its suspended stack alive.
     *
     * @var \WeakReference<\Fiber>|null
     */
    protected ?WeakReference $fiber = null;

    /**
     * The transaction depth inherited from the caller on each connection.
     *
     * @var \WeakMap<\Illuminate\Database\Connection, int>
     */
    protected WeakMap $levels;

    /**
     * The waiting outcome, if the workflow suspended.
     */
    public ?Outcome $suspension = null;

    /**
     * Create a new execution boundary.
     */
    public function __construct(protected ?DatabaseManager $database)
    {
        $this->levels = new WeakMap;
    }

    /**
     * Run the workflow once. A later advance replays the journal in a fresh Fiber.
     */
    public function execute(Closure $callback): mixed
    {
        foreach ($this->database?->getConnections() ?? [] as $connection) {
            $this->levels[$connection] = $connection->transactionLevel();
        }

        try {
            $output = $this->invoke($callback);
        } finally {
            // Preserve the original exception if the workflow failed with a transaction open.
            $rolledBack = false;

            foreach ($this->openTransactions() as $connection) {
                $connection->rollBack($this->levels[$connection] ?? 0);
                $rolledBack = true;
            }
        }

        if ($rolledBack) {
            throw new WorkflowException('The workflow left a database transaction open. Finish the transaction within a step.');
        }

        return $output;
    }

    /**
     * Destroy the Fiber before returning so cleanup errors fail the advance.
     */
    protected function invoke(Closure $callback): mixed
    {
        $fiber = new Fiber($callback);
        $reference = $this->fiber = WeakReference::create($fiber);

        try {
            $fiber->start();

            if ($fiber->isTerminated()) {
                return $fiber->getReturn();
            }

            if ($this->suspension === null) {
                throw new WorkflowException('Use workflow operations instead of suspending the Fiber directly.');
            }
        } finally {
            $this->fiber = null;
            unset($fiber);
        }

        if ($reference->get() !== null) {
            throw new WorkflowException('A workflow must not retain a reference to its execution Fiber.');
        }

        return null;
    }

    /**
     * Prevent nested Fibers and cleanup code from mutating the journal.
     */
    public function ensureRunning(): void
    {
        if (! $this->fiber || $this->fiber->get() !== Fiber::getCurrent()) {
            throw new WorkflowException('Workflow operations must run in the active workflow Fiber.');
        }
    }

    /**
     * Return control to the engine without throwing through application code.
     */
    public function suspend(?DateTimeInterface $wakeAt): never
    {
        if ($this->openTransactions()->valid()) {
            throw new WorkflowException('Cannot suspend a workflow inside a database transaction. Finish the transaction within a step.');
        }

        $this->suspension = new Outcome(Status::Waiting, wakeAt: $wakeAt);

        Fiber::suspend();

        throw new WorkflowException('Workflow Fibers cannot be resumed directly.');
    }

    /**
     * Find transactions opened by this advance, including on newly connected databases.
     *
     * @return \Generator<int, \Illuminate\Database\Connection>
     */
    protected function openTransactions(): \Generator
    {
        foreach ($this->database?->getConnections() ?? [] as $connection) {
            if ($connection->transactionLevel() > ($this->levels[$connection] ?? 0)) {
                yield $connection;
            }
        }
    }
}
