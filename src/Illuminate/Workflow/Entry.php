<?php

namespace Illuminate\Workflow;

use DateTimeInterface;

class Entry
{
    /**
     * Create a new journal entry.
     */
    public function __construct(
        public Kind $kind,
        public string $name,
        public Status $status,
        public int $tries = 0,
        public ?string $output = null,
        public ?string $error = null,
        public ?DateTimeInterface $wakeAt = null,
        public ?DateTimeInterface $startedAt = null,
        public ?DateTimeInterface $finishedAt = null,
    ) {
    }

    /**
     * Create an entry from a store row.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            kind: Kind::from($row['kind']),
            name: $row['name'],
            status: Status::from($row['status']),
            tries: (int) ($row['tries'] ?? 0),
            output: $row['output'] ?? null,
            error: $row['error'] ?? null,
            wakeAt: isset($row['wake_at']) ? static::asDate($row['wake_at']) : null,
            startedAt: isset($row['started_at']) ? static::asDate($row['started_at']) : null,
            finishedAt: isset($row['finished_at']) ? static::asDate($row['finished_at']) : null,
        );
    }

    /**
     * Get the entry as an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'name' => $this->name,
            'status' => $this->status->value,
            'tries' => $this->tries,
            'output' => $this->output,
            'error' => $this->error,
            'wake_at' => $this->wakeAt?->format('Y-m-d H:i:s.u'),
            'started_at' => $this->startedAt?->format('Y-m-d H:i:s.u'),
            'finished_at' => $this->finishedAt?->format('Y-m-d H:i:s.u'),
        ];
    }

    /**
     * Convert a mixed date value into a DateTimeInterface instance.
     */
    protected static function asDate(mixed $value): ?DateTimeInterface
    {
        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return new \DateTimeImmutable($value);
        }

        return null;
    }
}
