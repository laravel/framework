<?php

namespace Illuminate\Workflow\Stores;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use Illuminate\Workflow\Claim;
use Illuminate\Workflow\ClaimState;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\TokenOwnedException;
use Illuminate\Workflow\Filter;
use Illuminate\Workflow\NewRun;
use Illuminate\Workflow\Outcome;
use Illuminate\Workflow\RunRecord;
use Illuminate\Workflow\Status;
use RuntimeException;

class DatabaseStore implements Store
{
    /**
     * How many runs one prune statement deletes.
     */
    protected const CHUNK = 200;

    /**
     * How many times a unique start or token claim may retry.
     */
    protected const NUMBER_TRIES = 10;

    /**
     * Unfinished run statuses.
     *
     * @var array<int, string>
     */
    protected array $unfinished = [
        Status::Pending->value,
        Status::Waiting->value,
        Status::Running->value,
    ];

    /**
     * Create a new database workflow store.
     */
    public function __construct(
        protected ConnectionInterface $connection,
        protected string $tablePrefix = '',
    ) {
    }

    /**
     * Persist a new run. Returns an existing run ID when a unique key collides.
     */
    public function create(NewRun $run): ?string
    {
        $record = RunRecord::fromNewRun($run);

        $row = [
            'id' => $record->id,
            'workflow' => $record->workflow,
            'input' => $record->input,
            'context' => $record->context,
            'connection' => $record->connection,
            'queue' => $record->queue,
            'status' => $record->status->value,
            'wake_at' => $this->formatDate($record->wakeAt),
            'created_at' => $this->formatDate($record->createdAt),
            'unique_key' => ($run->unique !== null && $run->unique !== '') ? $run->unique : null,
            'purge_data' => $record->purge,
        ];

        if ($run->unique === null || $run->unique === '') {
            $this->table('workflow_runs')->insert($row);
            $this->created($run);

            return null;
        }

        for ($i = 0; $i < static::NUMBER_TRIES; $i++) {
            $created = $this->table('workflow_runs')->insertOrIgnore($row);

            if ($created === 1) {
                $this->created($run);

                return null;
            }

            $holder = $this->table('workflow_runs')
                ->where('unique_key', $run->unique)
                ->value('id');

            if ($holder !== null) {
                return (string) $holder;
            }
        }

        throw new RuntimeException(
            "The run with the unique key [{$run->unique}] couldn't be saved."
        );
    }

    /**
     * Claim a run for advancement.
     */
    public function claim(string $id, int $leaseSeconds): Claim
    {
        $now = new DateTimeImmutable;
        $token = (string) Str::uuid();

        $claimed = $this->table('workflow_runs')
            ->where('id', $id)
            ->whereIn('status', $this->unfinished)
            ->where(function (Builder $query) use ($now) {
                $query->whereNull('leased_until')
                    ->orWhere('leased_until', '<=', $this->formatDate($now));
            })
            ->update([
                'status' => Status::Running->value,
                'leased_until' => $this->formatDate($now->modify("+{$leaseSeconds} seconds")),
                'lease_token' => $token,
            ]);

        if ($claimed === 0) {
            $status = $this->table('workflow_runs')->where('id', $id)->value('status');

            if ($status === null || Status::from((string) $status)->ended()) {
                return new Claim(ClaimState::Ended);
            }

            return new Claim(ClaimState::Held);
        }

        $run = $this->find($id);

        if ($run === null) {
            return new Claim(ClaimState::Ended);
        }

        return new Claim(
            ClaimState::Claimed,
            $run,
            $this->entries($id),
            $token,
        );
    }

    /**
     * Record or replace a journal entry.
     */
    public function record(string $id, string $lease, Entry $entry): void
    {
        $this->checkLease($id, $lease);

        $this->table('workflow_steps')->upsert(
            [[
                'run_id' => $id,
                'kind' => $entry->kind->value,
                'name' => $entry->name,
                'status' => $entry->status->value,
                'tries' => $entry->tries,
                'output' => $this->nullableString($entry->output),
                'error' => $this->nullableString($entry->error),
                'wake_at' => $this->formatDate($entry->wakeAt),
                'started_at' => $this->formatDate($entry->startedAt) ?? $this->formatDate(new DateTimeImmutable),
                'finished_at' => $this->formatDate($entry->finishedAt),
            ]],
            ['run_id', 'kind', 'name'],
            ['status', 'tries', 'output', 'error', 'wake_at', 'finished_at'],
        );
    }

    /**
     * Claim a token for the run and return a resume value when available.
     *
     * @return array{0: ?string, 1: bool}
     */
    public function wait(string $id, string $lease, string $token, int $number): array
    {
        $this->checkLease($id, $lease);
        $this->take($token, $id, $number);

        $value = $this->table('workflow_resumes')
            ->where('run_id', $id)
            ->where('token', $token)
            ->where('number', $number)
            ->value('value');

        if ($value === null) {
            return [null, false];
        }

        $this->stopWaiting($id, $lease, $token);

        return [(string) $value, true];
    }

    /**
     * Clear the waiting number for a token while retaining ownership.
     */
    public function stopWaiting(string $id, string $lease, string $token): void
    {
        $this->checkLease($id, $lease);

        $this->table('workflow_waits')
            ->where('token', $token)
            ->where('run_id', $id)
            ->update([
                'number' => null,
                'resumed_at' => null,
            ]);
    }

    /**
     * Deliver a resume value to the token's owning run.
     *
     * @return array{0: ?string, 1: bool}
     */
    public function resume(string $token, string $value): array
    {
        [$owner, $found] = $this->owner($token);

        if (! $found) {
            return [null, false];
        }

        $number = $this->keep($owner, $token, $value);
        $now = $this->formatDate(new DateTimeImmutable);

        $this->table('workflow_waits')
            ->where('token', $token)
            ->where('run_id', $owner)
            ->whereNotNull('number')
            ->where('number', '<=', $number)
            ->update(['resumed_at' => $now]);

        $due = $this->table('workflow_waits')
            ->where('token', $token)
            ->where('run_id', $owner)
            ->whereNotNull('number')
            ->where('number', '<=', $number)
            ->exists();

        return [$owner, $due];
    }

    /**
     * Get the run currently waiting on the token, if any.
     */
    public function waiting(string $token): ?string
    {
        $runId = $this->table('workflow_waits')
            ->where('token', $token)
            ->whereNotNull('number')
            ->value('run_id');

        return $runId !== null ? (string) $runId : null;
    }

    /**
     * Replace the run's attributes.
     *
     * @param  array<string, string>  $attributes
     */
    public function setAttributes(string $id, string $lease, array $attributes): void
    {
        $this->checkLease($id, $lease);

        $this->table('workflow_attributes')->where('run_id', $id)->delete();
        $this->writeAttributes($id, $attributes);
    }

    /**
     * Extend the active lease.
     */
    public function renew(string $id, string $lease, int $durationSeconds): void
    {
        $renewed = $this->holding($id, $lease)->update([
            'leased_until' => $this->formatDate(
                (new DateTimeImmutable)->modify("+{$durationSeconds} seconds")
            ),
        ]);

        if ($renewed === 0) {
            throw new LeaseLostException;
        }
    }

    /**
     * Release the lease and persist the advance outcome.
     */
    public function release(string $id, string $lease, Outcome $outcome, DateTimeInterface $now): void
    {
        if ($outcome->status !== Status::Completed && $outcome->status !== Status::Failed) {
            $released = $this->holding($id, $lease)->update([
                'status' => Status::Waiting->value,
                'wake_at' => $this->formatDate($outcome->wakeAt),
                'leased_until' => null,
                'lease_token' => null,
            ]);

            if ($released === 0) {
                throw new LeaseLostException;
            }

            return;
        }

        $record = $this->find($id);

        if ($record === null) {
            throw new LeaseLostException;
        }

        $record->end($outcome, $now);

        if (! $this->finish($record, $this->holding($id, $lease))) {
            throw new LeaseLostException;
        }
    }

    /**
     * Find a run by ID.
     */
    public function find(string $id): ?RunRecord
    {
        $runs = $this->selectRuns(
            $this->table('workflow_runs')->where('id', $id)
        );

        return $runs[0] ?? null;
    }

    /**
     * Get a run's journal entries in reach order.
     *
     * @return array<\Illuminate\Workflow\Entry>
     */
    public function entries(string $id): array
    {
        return $this->table('workflow_steps')
            ->where('run_id', $id)
            ->orderBy('id')
            ->get([
                'kind', 'name', 'status', 'tries', 'output', 'error',
                'wake_at', 'started_at', 'finished_at',
            ])
            ->map(fn ($row) => Entry::fromArray((array) $row))
            ->all();
    }

    /**
     * List runs matching the filter, newest first.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    public function list(Filter $filter): array
    {
        $query = $this->table('workflow_runs');

        if ($filter->status !== null) {
            $query->where('status', $filter->status->value);
        }

        if ($filter->workflow !== null) {
            $query->where('workflow', $filter->workflow);
        }

        foreach ($filter->attributes as $name => $value) {
            $query->whereIn('id', function (Builder $sub) use ($name, $value) {
                $sub->select('run_id')
                    ->from($this->tableName('workflow_attributes'))
                    ->where('name', $name)
                    ->where('value', $value);
            });
        }

        $query->orderByDesc('id');

        if ($filter->limit !== null && $filter->limit > 0) {
            $query->limit($filter->limit);
        }

        return $this->selectRuns($query);
    }

    /**
     * Cancel an unfinished run.
     */
    public function cancel(string $id, string $reason, DateTimeInterface $now): bool
    {
        $record = $this->find($id);

        if ($record === null || $record->status->ended()) {
            return false;
        }

        $record->cancel($reason, $now);

        return $this->finish(
            $record,
            $this->table('workflow_runs')->where('id', $id)->whereIn('status', $this->unfinished),
        );
    }

    /**
     * Retry a failed run from its failed step.
     */
    public function retry(string $id, DateTimeInterface $now): bool
    {
        $retried = $this->table('workflow_runs')
            ->where('id', $id)
            ->where('status', Status::Failed->value)
            ->where('purge_data', false)
            ->update([
                'status' => Status::Pending->value,
                'error' => null,
                'wake_at' => $this->formatDate($now),
                'finished_at' => null,
            ]);

        if ($retried === 0) {
            return false;
        }

        $this->table('workflow_steps')
            ->where('run_id', $id)
            ->where('status', Status::Failed->value)
            ->delete();

        return true;
    }

    /**
     * List overdue runs that should be advanced.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    public function overdue(DateTimeInterface $now): array
    {
        $system = new DateTimeImmutable;

        $query = $this->table('workflow_runs')->where(function (Builder $query) use ($now, $system) {
            $query->where(function (Builder $q) use ($now) {
                $q->whereIn('status', [Status::Pending->value, Status::Waiting->value])
                    ->where('wake_at', '<=', $this->formatDate($now));
            })->orWhere(function (Builder $q) use ($system) {
                $q->where('status', Status::Running->value)
                    ->where(function (Builder $inner) use ($system) {
                        $inner->whereNull('leased_until')
                            ->orWhere('leased_until', '<=', $this->formatDate($system));
                    });
            })->orWhere(function (Builder $q) {
                $q->where('status', Status::Waiting->value)
                    ->whereIn('id', function (Builder $sub) {
                        $sub->select('run_id')
                            ->from($this->tableName('workflow_waits'))
                            ->whereNotNull('number')
                            ->whereNotNull('resumed_at');
                    });
            });
        })->orderBy('id');

        return $this->selectRuns($query);
    }

    /**
     * Delete finished runs older than the given timestamp.
     */
    public function prune(DateTimeInterface $before): int
    {
        $deleted = 0;

        while (true) {
            $ids = $this->table('workflow_runs')
                ->where('finished_at', '<', $this->formatDate($before))
                ->orderBy('finished_at')
                ->limit(static::CHUNK)
                ->pluck('id')
                ->all();

            if ($ids === []) {
                return $deleted;
            }

            $this->table('workflow_steps')->whereIn('run_id', $ids)->delete();
            $this->table('workflow_attributes')->whereIn('run_id', $ids)->delete();
            $this->releaseTokens($ids);
            $this->forgetValues($ids);

            $deleted += $this->table('workflow_runs')->whereIn('id', $ids)->delete();
        }
    }

    /**
     * Claim tokens and write attributes for a newly created run.
     */
    protected function created(NewRun $run): void
    {
        foreach ($run->tokens as $token) {
            try {
                $this->take($token, $run->id, 0);
            } catch (TokenOwnedException $e) {
                $this->releaseTokens([$run->id]);
                $this->table('workflow_runs')->where('id', $run->id)->delete();

                throw $e;
            }
        }

        $this->writeAttributes($run->id, $run->attributes);
    }

    /**
     * Make the run own the token, waiting for the given number.
     */
    protected function take(string $token, string $runId, int $number): void
    {
        $n = $number > 0 ? $number : null;

        for ($i = 0; $i < static::NUMBER_TRIES; $i++) {
            $inserted = $this->table('workflow_waits')->insertOrIgnore([
                'token' => $token,
                'run_id' => $runId,
                'number' => $n,
                'resumed_at' => null,
            ]);

            if ($inserted === 1) {
                return;
            }

            [$owner, $found] = $this->owner($token);

            if ($found && $owner === $runId) {
                $this->table('workflow_waits')
                    ->where('token', $token)
                    ->where('run_id', $runId)
                    ->update([
                        'number' => $n,
                        'resumed_at' => null,
                    ]);

                return;
            }

            if ($found) {
                throw new TokenOwnedException($token, $owner);
            }
        }

        throw new RuntimeException(
            "The token [{$token}] changed hands too often to claim."
        );
    }

    /**
     * Get the unfinished run that owns the token, reclaiming finished owners.
     *
     * @return array{0: string, 1: bool}
     */
    protected function owner(string $token): array
    {
        $owner = $this->table('workflow_waits')->where('token', $token)->value('run_id');

        if ($owner === null) {
            return ['', false];
        }

        $owner = (string) $owner;

        $active = $this->table('workflow_runs')
            ->where('id', $owner)
            ->whereIn('status', $this->unfinished)
            ->exists();

        if ($active) {
            return [$owner, true];
        }

        $this->table('workflow_waits')
            ->where('token', $token)
            ->where('run_id', $owner)
            ->delete();

        return ['', false];
    }

    /**
     * Append a resume value for the owner and return its sequence number.
     */
    protected function keep(string $owner, string $token, string $value): int
    {
        for ($i = 0; $i < static::NUMBER_TRIES; $i++) {
            $last = $this->table('workflow_resumes')
                ->where('run_id', $owner)
                ->where('token', $token)
                ->max('number');

            $next = ((int) $last) + 1;

            $inserted = $this->table('workflow_resumes')->insertOrIgnore([
                'run_id' => $owner,
                'token' => $token,
                'number' => $next,
                'value' => $value,
                'created_at' => $this->formatDate(new DateTimeImmutable),
            ]);

            if ($inserted === 1) {
                return $next;
            }
        }

        throw new RuntimeException(
            "The token [{$token}] got too many resumes at once to number its value."
        );
    }

    /**
     * Persist a finished run and release its tokens.
     */
    protected function finish(RunRecord $record, Builder $guarded): bool
    {
        $values = [
            'status' => $record->status->value,
            'output' => $this->nullableString($record->output),
            'error' => $this->nullableString($record->error),
            'wake_at' => null,
            'finished_at' => $this->formatDate($record->finishedAt),
            'leased_until' => null,
            'lease_token' => null,
            'unique_key' => null,
        ];

        if ($record->purge) {
            $values['input'] = $record->input;
            $values['context'] = $record->context;
        }

        $finished = $guarded->update($values);

        if ($finished === 0) {
            return false;
        }

        if ($record->purge) {
            $this->table('workflow_steps')
                ->where('run_id', $record->id)
                ->update([
                    'output' => null,
                    'error' => null,
                ]);
        }

        $this->releaseTokens([$record->id]);

        if ($record->status !== Status::Failed || $record->purge) {
            $this->forgetValues([$record->id]);
        }

        return true;
    }

    /**
     * Ensure the lease is still the active fencing token.
     */
    protected function checkLease(string $id, string $lease): void
    {
        $held = $this->holding($id, $lease)->exists();

        if (! $held) {
            throw new LeaseLostException;
        }
    }

    /**
     * Query for a run held under the given lease.
     */
    protected function holding(string $id, string $lease): Builder
    {
        return $this->table('workflow_runs')
            ->where('id', $id)
            ->where('status', Status::Running->value)
            ->where('lease_token', $lease);
    }

    /**
     * Release the given runs' tokens.
     *
     * @param  array<int, string>  $ids
     */
    protected function releaseTokens(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $this->table('workflow_waits')->whereIn('run_id', $ids)->delete();
    }

    /**
     * Forget resume values kept for the given runs.
     *
     * @param  array<int, string>  $ids
     */
    protected function forgetValues(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $this->table('workflow_resumes')->whereIn('run_id', $ids)->delete();
    }

    /**
     * Write attribute rows for a run.
     *
     * @param  array<string, string>  $attributes
     */
    protected function writeAttributes(string $id, array $attributes): void
    {
        if ($attributes === []) {
            return;
        }

        ksort($attributes);

        $rows = [];

        foreach ($attributes as $name => $value) {
            $rows[] = [
                'run_id' => $id,
                'name' => $name,
                'value' => $value,
            ];
        }

        $this->table('workflow_attributes')->insert($rows);
    }

    /**
     * Select run records and attach their attributes.
     *
     * @return array<\Illuminate\Workflow\RunRecord>
     */
    protected function selectRuns(Builder $query): array
    {
        $rows = $query->get([
            'id', 'workflow', 'input', 'context', 'connection', 'queue', 'status',
            'output', 'error', 'wake_at', 'created_at', 'finished_at', 'purge_data',
        ]);

        if ($rows->isEmpty()) {
            return [];
        }

        $runs = [];
        $byId = [];

        foreach ($rows as $index => $row) {
            $row = (array) $row;
            $run = new RunRecord(
                id: (string) $row['id'],
                workflow: (string) $row['workflow'],
                input: (string) $row['input'],
                context: (string) $row['context'],
                connection: (string) $row['connection'],
                queue: (string) $row['queue'],
                status: Status::from((string) $row['status']),
                output: $row['output'] ?? null,
                error: $row['error'] ?? null,
                wakeAt: $this->asDate($row['wake_at'] ?? null),
                createdAt: $this->asDate($row['created_at'] ?? null),
                finishedAt: $this->asDate($row['finished_at'] ?? null),
                attributes: [],
                purge: (bool) ($row['purge_data'] ?? false),
            );

            $runs[] = $run;
            $byId[(string) $row['id']] = $index;
        }

        foreach (array_chunk(array_keys($byId), static::CHUNK) as $chunk) {
            $attributes = $this->table('workflow_attributes')
                ->whereIn('run_id', $chunk)
                ->get(['run_id', 'name', 'value']);

            foreach ($attributes as $attribute) {
                $attribute = (array) $attribute;
                $runs[$byId[(string) $attribute['run_id']]]->attributes[(string) $attribute['name']] = (string) $attribute['value'];
            }
        }

        return $runs;
    }

    /**
     * Get a query builder for a prefixed workflow table.
     */
    protected function table(string $name): Builder
    {
        return $this->connection->table($this->tableName($name));
    }

    /**
     * Get the prefixed table name.
     */
    protected function tableName(string $name): string
    {
        return $this->tablePrefix.$name;
    }

    /**
     * Format a date for storage, or null.
     */
    protected function formatDate(?DateTimeInterface $value): ?string
    {
        return $value?->format('Y-m-d H:i:s.u');
    }

    /**
     * Convert a stored date value into a DateTimeInterface.
     */
    protected function asDate(mixed $value): ?DateTimeInterface
    {
        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return new DateTimeImmutable($value);
        }

        return null;
    }

    /**
     * Return the string, or null when empty.
     */
    protected function nullableString(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : $value;
    }
}
