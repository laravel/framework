<?php

namespace Illuminate\Workflow\Stores;

use DateTimeInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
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
use RuntimeException;

class DatabaseStore implements Store
{
    use InteractsWithTime;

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
    ) {
    }

    /**
     * Persist a new run. Returns an existing run ID when a unique key collides.
     */
    public function create(NewRun $run): ?string
    {
        return $this->connection->transaction(function () use ($run) {
            $record = RunRecord::fromNewRun($run);

            $row = [
                'id' => $record->id,
                'workflow' => $record->workflow,
                'input' => $record->input,
                'context' => $record->context,
                'connection' => $record->connection,
                'queue' => $record->queue,
                'status' => $record->status->value,
                'wake_at' => static::fromDateTime($record->wakeAt),
                'created_at' => static::fromDateTime($record->createdAt),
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

            throw new RuntimeException("Unable to create a workflow run for unique key [{$run->unique}].");
        });
    }

    /**
     * Claim a run for advancement.
     */
    public function claim(string $id, int $leaseSeconds): Claim
    {
        $now = $this->currentTime();
        $token = (string) Str::uuid();

        $claimed = $this->table('workflow_runs')
            ->where('id', $id)
            ->whereIn('status', $this->unfinished)
            ->where(function (Builder $query) use ($now) {
                $query->whereNull('leased_until')
                    ->orWhere('leased_until', '<=', static::fromDateTime($now));
            })
            ->update([
                'status' => Status::Running->value,
                'leased_until' => static::fromDateTime($now->addSeconds($leaseSeconds)),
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
            $this->journal($id),
            $token,
        );
    }

    /**
     * Record or replace a journal entry.
     */
    public function record(string $id, string $lease, Entry $entry): void
    {
        $this->connection->transaction(function () use ($id, $lease, $entry) {
            $this->checkLease($id, $lease);

            if ($entry->kind === Kind::Token) {
                $this->take(json_decode($entry->output, true, flags: JSON_THROW_ON_ERROR), $id, 0);
            }

            $this->table('workflow_steps')->upsert(
                [[
                    'run_id' => $id,
                    'kind' => $entry->kind->value,
                    'name' => $entry->name,
                    'status' => $entry->status->value,
                    'tries' => $entry->tries,
                    'output' => $this->nullableString($entry->output),
                    'error' => $this->nullableString($entry->error),
                    'wake_at' => static::fromDateTime($entry->wakeAt),
                    'started_at' => static::fromDateTime($entry->startedAt) ?? static::fromDateTime($this->currentTime()),
                    'finished_at' => static::fromDateTime($entry->finishedAt),
                ]],
                ['run_id', 'kind', 'name'],
                ['status', 'tries', 'output', 'error', 'wake_at', 'finished_at'],
            );
        });
    }

    /**
     * Return the numbered JSON value if it arrived by the deadline, or null.
     */
    public function wait(string $id, string $lease, string $token, int $number, ?DateTimeInterface $deadline = null): ?string
    {
        return $this->connection->transaction(function () use ($id, $lease, $token, $number, $deadline) {
            $this->checkLease($id, $lease);
            $this->take($token, $id, $number);

            $value = $this->table('workflow_resumes')
                ->where('run_id', $id)
                ->where('token', $token)
                ->where('number', $number)
                ->when($deadline, fn ($query) => $query->where('created_at', '<=', static::fromDateTime($deadline)))
                ->value('value');

            if ($value !== null || ($deadline !== null && $deadline <= $this->currentTime())) {
                $this->table('workflow_waits')
                    ->where('token', $token)
                    ->where('run_id', $id)
                    ->update(['number' => null, 'resumed_at' => null]);
            }

            return $value;
        });
    }

    /**
     * Deliver a resume value to the token's owning run.
     *
     * @return array{0: ?string, 1: bool}
     */
    public function resume(string $token, string $value): array
    {
        return $this->connection->transaction(function () use ($token, $value) {
            [$owner, $found] = $this->owner($token);

            if (! $found) {
                return [null, false];
            }

            $number = $this->keep($owner, $token, $value);
            $now = static::fromDateTime($this->currentTime());

            $this->table('workflow_waits')
                ->where('token', $token)
                ->where('run_id', $owner)
                ->whereNotNull('number')
                ->where('number', '<=', $number)
                ->update(['resumed_at' => $now]);

            $due = $this->table('workflow_waits')
                ->where('token', $token)
                ->where('run_id', $owner)
                ->where('number', $number)
                ->exists();

            return [$owner, $due];
        });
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
        $this->connection->transaction(function () use ($id, $lease, $attributes) {
            $this->checkLease($id, $lease);

            $this->table('workflow_attributes')->where('run_id', $id)->delete();
            $this->writeAttributes($id, $attributes);
        });
    }

    /**
     * Extend the active lease.
     */
    public function renew(string $id, string $lease, int $durationSeconds): void
    {
        $renewed = $this->holding($id, $lease)->update([
            'leased_until' => static::fromDateTime(
                $this->currentTime()->addSeconds($durationSeconds)
            ),
        ]);

        // MySQL reports zero affected rows when the expiration is unchanged.
        if ($renewed === 0 && ! $this->holding($id, $lease)->exists()) {
            throw new LeaseLostException($id);
        }
    }

    /**
     * Release the lease and persist the advance outcome.
     */
    public function release(string $id, string $lease, Outcome $outcome, DateTimeInterface $now): void
    {
        $this->connection->transaction(function () use ($id, $lease, $outcome, $now) {
            if ($outcome->status !== Status::Completed && $outcome->status !== Status::Failed) {
                $released = $this->holding($id, $lease)->update([
                    ...($outcome->context === null ? [] : ['context' => $outcome->context]),
                    'status' => Status::Waiting->value,
                    'wake_at' => static::fromDateTime($outcome->wakeAt),
                    'leased_until' => null,
                    'lease_token' => null,
                ]);

                if ($released === 0) {
                    throw new LeaseLostException($id);
                }

                return;
            }

            $record = $this->find($id);

            if ($record === null) {
                throw new LeaseLostException($id);
            }

            $record->end($outcome, $now);

            if (! $this->finish($record, $this->holding($id, $lease))) {
                throw new LeaseLostException($id);
            }
        });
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
        return iterator_to_array($this->journal($id), false);
    }

    /**
     * Stream journal rows into the run's index without retaining a second copy.
     *
     * @return iterable<\Illuminate\Workflow\Entry>
     */
    protected function journal(string $id): iterable
    {
        return $this->table('workflow_steps')
            ->where('run_id', $id)
            ->orderBy('id')
            ->select([
                'kind', 'name', 'status', 'tries', 'output', 'error',
                'wake_at', 'started_at', 'finished_at',
            ])
            ->cursor()
            ->map(fn ($row) => Entry::fromArray((array) $row));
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
        return $this->connection->transaction(function () use ($id, $reason, $now) {
            $record = $this->find($id);

            if ($record === null || $record->status->ended()) {
                return false;
            }

            $record->cancel($reason, $now);

            return $this->finish(
                $record,
                $this->table('workflow_runs')->where('id', $id)->whereIn('status', $this->unfinished),
            );
        });
    }

    /**
     * Retry a failed run from its failed step.
     */
    public function retry(string $id, DateTimeInterface $now): bool
    {
        return $this->connection->transaction(function () use ($id, $now) {
            $retried = $this->table('workflow_runs')
                ->where('id', $id)
                ->where('status', Status::Failed->value)
                ->where('input', '!=', RunRecord::PURGED_INPUT)
                ->update([
                    'status' => Status::Pending->value,
                    'error' => null,
                    'wake_at' => static::fromDateTime($now),
                    'finished_at' => null,
                ]);

            if ($retried === 0) {
                return false;
            }

            $tokens = $this->table('workflow_steps')
                ->where('run_id', $id)
                ->where('kind', Kind::Token->value)
                ->pluck('output');

            foreach ($tokens as $token) {
                $this->take(json_decode($token, true, flags: JSON_THROW_ON_ERROR), $id, 0);
            }

            $this->table('workflow_steps')
                ->where('run_id', $id)
                ->where('status', Status::Failed->value)
                ->delete();

            return true;
        });
    }

    /**
     * List overdue runs that should be advanced.
     *
     * @return iterable<object{id: string, connection: string, queue: string}>
     */
    public function overdue(DateTimeInterface $now): iterable
    {
        $system = $this->currentTime();

        $query = $this->table('workflow_runs')->where(function (Builder $query) use ($now, $system) {
            $query->where(function (Builder $q) use ($now) {
                $q->whereIn('status', [Status::Pending->value, Status::Waiting->value])
                    ->where('wake_at', '<=', static::fromDateTime($now));
            })->orWhere(function (Builder $q) use ($system) {
                $q->where('status', Status::Running->value)
                    ->where(function (Builder $inner) use ($system) {
                        $inner->whereNull('leased_until')
                            ->orWhere('leased_until', '<=', static::fromDateTime($system));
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
        });

        return $query->select(['id', 'connection', 'queue'])->lazyById(static::CHUNK);
    }

    /**
     * Delete finished runs older than the given timestamp.
     */
    public function prune(DateTimeInterface $before): int
    {
        $deleted = 0;

        while (true) {
            $count = $this->connection->transaction(function () use ($before) {
                $ids = $this->table('workflow_runs')
                    ->where('finished_at', '<', static::fromDateTime($before))
                    ->orderBy('finished_at')
                    ->lockForUpdate()
                    ->limit(static::CHUNK)
                    ->pluck('id')
                    ->all();

                if ($ids === []) {
                    return 0;
                }

                $this->table('workflow_steps')->whereIn('run_id', $ids)->delete();
                $this->table('workflow_attributes')->whereIn('run_id', $ids)->delete();
                $this->releaseTokens($ids);
                $this->forgetValues($ids);

                return $this->table('workflow_runs')->whereIn('id', $ids)->delete();
            });

            $deleted += $count;

            if ($count === 0) {
                return $deleted;
            }
        }
    }

    /**
     * Claim tokens and write attributes for a newly created run.
     */
    protected function created(NewRun $run): void
    {
        foreach ($run->tokens as $token) {
            $this->take($token, $run->id, 0);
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

        throw new RuntimeException("Unable to claim token [{$token}] because its ownership kept changing.");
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
            ->lockForUpdate()
            ->first(['id']);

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
        // The owning run is locked for the duration of resume.
        $last = $this->table('workflow_resumes')
            ->where('run_id', $owner)
            ->where('token', $token)
            ->orderByDesc('number')
            ->lockForUpdate()
            ->value('number');

        $next = ((int) $last) + 1;

        if ($next > Run::INBOX_READS) {
            throw new WorkflowException('A workflow token may receive at most '.Run::INBOX_READS.' values.');
        }

        $this->table('workflow_resumes')->insert([
            'run_id' => $owner,
            'token' => $token,
            'number' => $next,
            'value' => $value,
            'created_at' => static::fromDateTime($this->currentTime()),
        ]);

        return $next;
    }

    /**
     * Persist a finished run and release its tokens.
     */
    protected function finish(RunRecord $record, Builder $guarded): bool
    {
        $values = [
            'status' => $record->status->value,
            'context' => $record->context,
            'output' => $this->nullableString($record->output),
            'error' => $this->nullableString($record->error),
            'wake_at' => null,
            'finished_at' => static::fromDateTime($record->finishedAt),
            'leased_until' => null,
            'lease_token' => null,
            'unique_key' => null,
        ];

        if ($record->shouldPurge()) {
            $values['input'] = $record->input;
        }

        $finished = $guarded->update($values);

        if ($finished === 0) {
            return false;
        }

        if ($record->shouldPurge()) {
            $this->table('workflow_steps')
                ->where('run_id', $record->id)
                ->update([
                    'output' => null,
                    'error' => null,
                ]);
        }

        $this->releaseTokens([$record->id]);

        if ($record->status !== Status::Failed) {
            $this->forgetValues([$record->id]);
        }

        return true;
    }

    /**
     * Ensure the lease is still the active fencing token.
     */
    protected function checkLease(string $id, string $lease): void
    {
        $held = $this->holding($id, $lease)->lockForUpdate()->first(['id']);

        if (! $held) {
            throw new LeaseLostException($id);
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
                wakeAt: static::asTime($row['wake_at'] ?? null),
                createdAt: static::asTime($row['created_at'] ?? null),
                finishedAt: static::asTime($row['finished_at'] ?? null),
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
     * Get a query builder for a workflow table.
     */
    protected function table(string $name): Builder
    {
        return $this->connection->table($this->tableName($name))->useWritePdo();
    }

    /**
     * Get the name of a workflow table.
     */
    protected function tableName(string $name): string
    {
        return $name;
    }

    /**
     * Return the string, or null when empty.
     */
    protected function nullableString(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : $value;
    }
}
