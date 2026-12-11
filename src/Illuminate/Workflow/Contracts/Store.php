<?php

namespace Illuminate\Workflow\Contracts;

use DateTimeInterface;
use Illuminate\Workflow\Claim;
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\Filter;
use Illuminate\Workflow\NewRun;
use Illuminate\Workflow\Outcome;
use Illuminate\Workflow\RunRecord;

interface Store
{
    /**
     * Persist a new run. Returns an existing run ID when a unique key collides.
     *
     * @return string|null Existing run ID when deduplicated, otherwise null.
     */
    public function create(NewRun $run): ?string;

    /**
     * Claim a run for advancement.
     */
    public function claim(string $id, int $leaseSeconds): Claim;

    /**
     * Record or replace a journal entry.
     */
    public function record(string $id, string $lease, Entry $entry): void;

    /**
     * Claim a token for the run and return a resume value when available.
     *
     * @return array{0: ?string, 1: bool}
     */
    public function wait(string $id, string $lease, string $token, int $number): array;

    /**
     * Clear the waiting number for a token while retaining ownership.
     */
    public function stopWaiting(string $id, string $lease, string $token): void;

    /**
     * Deliver a resume value to the token's owning run.
     *
     * @return array{0: ?string, 1: bool} Owner run ID and whether the run is waiting for this value.
     */
    public function resume(string $token, string $value): array;

    /**
     * Get the run currently waiting on the token, if any.
     */
    public function waiting(string $token): ?string;

    /**
     * Replace the run's attributes.
     *
     * @param  array<string, string>  $attributes
     */
    public function setAttributes(string $id, string $lease, array $attributes): void;

    /**
     * Extend the active lease.
     */
    public function renew(string $id, string $lease, int $durationSeconds): void;

    /**
     * Release the lease and persist the advance outcome.
     */
    public function release(string $id, string $lease, Outcome $outcome, DateTimeInterface $now): void;

    /**
     * Find a run by ID.
     */
    public function find(string $id): ?RunRecord;

    /**
     * Get a run's journal entries in reach order.
     *
     * @return array<\Illuminate\Workflow\Entry>
     */
    public function entries(string $id): array;

    /**
     * List runs matching the filter, newest first.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    public function list(Filter $filter): array;

    /**
     * Cancel an unfinished run.
     */
    public function cancel(string $id, string $reason, DateTimeInterface $now): bool;

    /**
     * Retry a failed run from its failed step.
     */
    public function retry(string $id, DateTimeInterface $now): bool;

    /**
     * List overdue runs that should be advanced.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    public function overdue(DateTimeInterface $now): array;

    /**
     * Delete finished runs older than the given timestamp.
     */
    public function prune(DateTimeInterface $before): int;
}
