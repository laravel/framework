<?php

namespace Illuminate\Workflow\Stores;

use DateTimeInterface;
use Illuminate\Workflow\Claim;
use Illuminate\Workflow\ClaimState;
use Illuminate\Workflow\Concerns\InteractsWithTime;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\TokenOwnedException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Filter;
use Illuminate\Workflow\Kind;
use Illuminate\Workflow\NewRun;
use Illuminate\Workflow\Outcome;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\RunRecord;
use Illuminate\Workflow\Status;

class MemoryStore implements Store
{
    use InteractsWithTime;

    /**
     * The runs keyed by ID.
     *
     * @var array<string, array{run: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>, leased_until: ?\Carbon\CarbonImmutable, lease: string, next_lease: int, unique_holder: string}>
     */
    protected array $runs = [];

    /**
     * Run IDs in ascending (oldest-first) order.
     *
     * @var array<int, string>
     */
    protected array $order = [];

    /**
     * Token owners keyed by token.
     *
     * @var array<string, array{run: string, number: int}>
     */
    protected array $owners = [];

    /**
     * Resume values keyed by "runId\0token".
     *
     * @var array<string, array<int, array{value: string, created_at: \DateTimeInterface}>>
     */
    protected array $values = [];

    /**
     * Unique keys held by unfinished runs.
     *
     * @var array<string, string>
     */
    protected array $unique = [];

    /**
     * Persist a new run. Returns an existing run ID when a unique key collides.
     */
    public function create(NewRun $run): ?string
    {
        if ($run->unique !== null && $run->unique !== '' && isset($this->unique[$run->unique])) {
            return $this->unique[$run->unique];
        }

        foreach ($run->tokens as $token) {
            if (($owner = $this->otherOwner($token, $run->id)) !== null) {
                throw new TokenOwnedException($token, $owner);
            }
        }

        if ($run->unique !== null && $run->unique !== '') {
            $this->unique[$run->unique] = $run->id;
        }

        foreach ($run->tokens as $token) {
            $this->owners[$token] = ['run' => $run->id, 'number' => 0];
        }

        $this->runs[$run->id] = [
            'run' => $this->cloneRecord(RunRecord::fromNewRun($run)),
            'entries' => [],
            'leased_until' => null,
            'lease' => '',
            'next_lease' => 0,
            'unique_holder' => $run->unique ?? '',
        ];

        $this->order[] = $run->id;
        sort($this->order);

        return null;
    }

    /**
     * Claim a run for advancement.
     */
    public function claim(string $id, int $leaseSeconds): Claim
    {
        if (! isset($this->runs[$id]) || $this->runs[$id]['run']->status->ended()) {
            return new Claim(ClaimState::Ended);
        }

        $kept = &$this->runs[$id];

        if ($this->leased($kept)) {
            return new Claim(ClaimState::Held);
        }

        $kept['run']->status = Status::Running;
        $kept['leased_until'] = $this->currentTime()->addSeconds($leaseSeconds);
        $kept['next_lease']++;
        $kept['lease'] = (string) $kept['next_lease'];

        return new Claim(
            ClaimState::Claimed,
            $this->cloneRecord($kept['run']),
            $this->cloneEntries($kept['entries']),
            $kept['lease'],
        );
    }

    /**
     * Record or replace a journal entry.
     */
    public function record(string $id, string $lease, Entry $entry): void
    {
        $kept = $this->holding($id, $lease);

        if ($kept === null) {
            throw new LeaseLostException($id);
        }

        if ($entry->kind === Kind::Token) {
            $token = json_decode($entry->output, true, flags: JSON_THROW_ON_ERROR);

            if (($owner = $this->otherOwner($token, $id)) !== null) {
                throw new TokenOwnedException($token, $owner);
            }

            $this->owners[$token] = ['run' => $id, 'number' => 0];
        }

        foreach ($this->runs[$id]['entries'] as $i => $existing) {
            if ($existing->kind === $entry->kind && $existing->name === $entry->name) {
                $this->runs[$id]['entries'][$i] = clone $entry;

                return;
            }
        }

        $this->runs[$id]['entries'][] = clone $entry;
    }

    /**
     * Return the numbered JSON value if it arrived by the deadline, or null.
     */
    public function wait(string $id, string $lease, string $token, int $number, ?DateTimeInterface $deadline = null): ?string
    {
        if ($this->holding($id, $lease) === null) {
            throw new LeaseLostException($id);
        }

        if (($owner = $this->otherOwner($token, $id)) !== null) {
            throw new TokenOwnedException($token, $owner);
        }

        $values = $this->values[$this->valueKey($id, $token)] ?? [];

        $message = $values[$number - 1] ?? null;
        $received = $message !== null && ($deadline === null || $message['created_at'] <= $deadline);
        $expired = $deadline !== null && $deadline <= $this->currentTime();

        $this->owners[$token] = ['run' => $id, 'number' => $received || $expired ? 0 : $number];

        return $received ? $message['value'] : null;
    }

    /**
     * Deliver a resume value to the token's owning run.
     *
     * @return array{0: ?string, 1: bool}
     */
    public function resume(string $token, string $value): array
    {
        if (! isset($this->owners[$token])) {
            return [null, false];
        }

        $owner = $this->owners[$token];
        $key = $this->valueKey($owner['run'], $token);

        if (count($this->values[$key] ?? []) >= Run::INBOX_READS) {
            throw new WorkflowException('A workflow token may receive at most '.Run::INBOX_READS.' values.');
        }

        $this->values[$key][] = ['value' => $value, 'created_at' => $this->currentTime()];

        $due = $owner['number'] > 0 && $owner['number'] === count($this->values[$key]);

        return [$owner['run'], $due];
    }

    /**
     * Get the run currently waiting on the token, if any.
     */
    public function waiting(string $token): ?string
    {
        if (isset($this->owners[$token]) && $this->owners[$token]['number'] > 0) {
            return $this->owners[$token]['run'];
        }

        return null;
    }

    /**
     * Replace the run's attributes.
     *
     * @param  array<string, string>  $attributes
     */
    public function setAttributes(string $id, string $lease, array $attributes): void
    {
        $kept = $this->holding($id, $lease);

        if ($kept === null) {
            throw new LeaseLostException($id);
        }

        $this->runs[$id]['run']->attributes = $attributes;
    }

    /**
     * Extend the active lease.
     */
    public function renew(string $id, string $lease, int $durationSeconds): void
    {
        $kept = $this->holding($id, $lease);

        if ($kept === null) {
            throw new LeaseLostException($id);
        }

        $this->runs[$id]['leased_until'] = $this->currentTime()->addSeconds($durationSeconds);
    }

    /**
     * Release the lease and persist the advance outcome.
     */
    public function release(string $id, string $lease, Outcome $outcome, DateTimeInterface $now): void
    {
        $kept = $this->holding($id, $lease);

        if ($kept === null) {
            throw new LeaseLostException($id);
        }

        $this->runs[$id]['run']->end($outcome, $now);
        $this->runs[$id]['leased_until'] = null;
        $this->runs[$id]['lease'] = '';

        if ($this->runs[$id]['run']->status->ended()) {
            $this->finish($id);
        }
    }

    /**
     * Find a run by ID.
     */
    public function find(string $id): ?RunRecord
    {
        if (! isset($this->runs[$id])) {
            return null;
        }

        return $this->cloneRecord($this->runs[$id]['run']);
    }

    /**
     * Get a run's journal entries in reach order.
     *
     * @return array<\Illuminate\Workflow\Entry>
     */
    public function entries(string $id): array
    {
        if (! isset($this->runs[$id])) {
            return [];
        }

        return $this->cloneEntries($this->runs[$id]['entries']);
    }

    /**
     * List runs matching the filter, newest first.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    public function list(Filter $filter): array
    {
        $runs = [];

        foreach (array_reverse($this->order) as $id) {
            if ($filter->limit !== null && $filter->limit > 0 && count($runs) >= $filter->limit) {
                break;
            }

            $run = $this->runs[$id]['run'];

            if ($filter->matches($run)) {
                $runs[] = $this->cloneRecord($run);
            }
        }

        return $runs;
    }

    /**
     * Cancel an unfinished run.
     */
    public function cancel(string $id, string $reason, DateTimeInterface $now): bool
    {
        if (! isset($this->runs[$id]) || $this->runs[$id]['run']->status->ended()) {
            return false;
        }

        $this->runs[$id]['run']->cancel($reason, $now);
        $this->runs[$id]['leased_until'] = null;
        $this->runs[$id]['lease'] = '';
        $this->finish($id);

        return true;
    }

    /**
     * Retry a failed run from its failed step.
     */
    public function retry(string $id, DateTimeInterface $now): bool
    {
        if (! isset($this->runs[$id])) {
            return false;
        }

        $run = $this->runs[$id]['run'];

        if ($run->status !== Status::Failed || $run->purged()) {
            return false;
        }

        $tokens = [];

        foreach ($this->runs[$id]['entries'] as $entry) {
            if ($entry->kind === Kind::Token) {
                $token = json_decode($entry->output, true, flags: JSON_THROW_ON_ERROR);

                if (($owner = $this->otherOwner($token, $id)) !== null) {
                    throw new TokenOwnedException($token, $owner);
                }

                $tokens[$token] = ['run' => $id, 'number' => 0];
            }
        }

        $this->owners = $tokens + $this->owners;

        $run->status = Status::Pending;
        $run->error = null;
        $run->wakeAt = $now;
        $run->finishedAt = null;

        $this->runs[$id]['entries'] = array_values(array_filter(
            $this->runs[$id]['entries'],
            fn (Entry $entry) => $entry->status !== Status::Failed,
        ));

        return true;
    }

    /**
     * List overdue runs that should be advanced.
     *
     * @return iterable<object{id: string, connection: string, queue: string}>
     */
    public function overdue(DateTimeInterface $now): iterable
    {
        $resumed = [];

        foreach ($this->owners as $token => $owner) {
            $values = $this->values[$this->valueKey($owner['run'], $token)] ?? [];

            if ($owner['number'] > 0 && $owner['number'] <= count($values)) {
                $resumed[$owner['run']] = true;
            }
        }

        foreach ($this->order as $id) {
            $kept = $this->runs[$id];
            $run = $kept['run'];
            $due = $run->wakeAt !== null && $run->wakeAt <= $now;

            switch ($run->status) {
                case Status::Pending:
                    break;
                case Status::Waiting:
                    $due = $due || isset($resumed[$id]);
                    break;
                case Status::Running:
                    $due = ! $this->leased($kept);
                    break;
                default:
                    $due = false;
            }

            if ($due) {
                yield (object) ['id' => $id, 'connection' => $run->connection, 'queue' => $run->queue];
            }
        }
    }

    /**
     * Delete finished runs older than the given timestamp.
     */
    public function prune(DateTimeInterface $before): int
    {
        $deleted = 0;
        $remaining = [];

        foreach ($this->order as $id) {
            $run = $this->runs[$id]['run'];

            if (! $run->status->ended() || $run->finishedAt === null || $run->finishedAt >= $before) {
                $remaining[] = $id;

                continue;
            }

            unset($this->runs[$id]);
            $this->releaseTokens($id);
            $this->forgetValues($id);
            $deleted++;
        }

        $this->order = $remaining;

        return $deleted;
    }

    /**
     * Determine whether the kept run currently holds an unexpired lease.
     *
     * @param  array{run: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>, leased_until: ?\Carbon\CarbonImmutable, lease: string, next_lease: int, unique_holder: string}  $kept
     */
    protected function leased(array $kept): bool
    {
        return $kept['leased_until'] !== null && $kept['leased_until'] > $this->currentTime();
    }

    /**
     * Get the kept run when the lease is still the active fencing token.
     *
     * @return array{run: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>, leased_until: ?\Carbon\CarbonImmutable, lease: string, next_lease: int, unique_holder: string}|null
     */
    protected function holding(string $id, string $lease): ?array
    {
        if (! isset($this->runs[$id])) {
            return null;
        }

        $kept = $this->runs[$id];

        if ($kept['run']->status === Status::Running && $kept['lease'] === $lease) {
            return $kept;
        }

        return null;
    }

    /**
     * Get another unfinished run that owns the token, if any.
     */
    protected function otherOwner(string $token, string $id): ?string
    {
        if (! isset($this->owners[$token]) || $this->owners[$token]['run'] === $id) {
            return null;
        }

        return $this->owners[$token]['run'];
    }

    /**
     * Release every token owned by the run.
     */
    protected function releaseTokens(string $id): void
    {
        foreach ($this->owners as $token => $owner) {
            if ($owner['run'] === $id) {
                unset($this->owners[$token]);
            }
        }
    }

    /**
     * Forget resume values kept for the run.
     */
    protected function forgetValues(string $id): void
    {
        $prefix = $id."\0";

        foreach ($this->values as $key => $_) {
            if (str_starts_with($key, $prefix)) {
                unset($this->values[$key]);
            }
        }
    }

    /**
     * Give up the run's unique key and tokens after it ends.
     */
    protected function finish(string $id): void
    {
        $kept = &$this->runs[$id];

        if ($kept['unique_holder'] !== '') {
            unset($this->unique[$kept['unique_holder']]);
            $kept['unique_holder'] = '';
        }

        if ($kept['run']->shouldPurge()) {
            foreach ($kept['entries'] as $entry) {
                $entry->output = null;
                $entry->error = null;
            }
        }

        $this->releaseTokens($id);

        if ($kept['run']->status !== Status::Failed) {
            $this->forgetValues($id);
        }
    }

    /**
     * Build the composite key for a run's token values.
     */
    protected function valueKey(string $id, string $token): string
    {
        return $id."\0".$token;
    }

    /**
     * Clone a run record and its attributes map.
     */
    protected function cloneRecord(RunRecord $record): RunRecord
    {
        $clone = clone $record;
        $clone->attributes = $record->attributes;

        return $clone;
    }

    /**
     * Clone a list of journal entries.
     *
     * @param  array<\Illuminate\Workflow\Entry>  $entries
     * @return array<\Illuminate\Workflow\Entry>
     */
    protected function cloneEntries(array $entries): array
    {
        return array_map(fn (Entry $entry) => clone $entry, $entries);
    }
}
