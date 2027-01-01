<?php

namespace Illuminate\Workflow;

use InvalidArgumentException;

enum Status: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Waiting = 'waiting';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * Parse a status name into a Status enum.
     *
     * @throws \InvalidArgumentException
     */
    public static function parse(string $name): self
    {
        $status = self::tryFrom($name);

        if ($status === null) {
            throw new InvalidArgumentException(
                "Workflow status [{$name}] is invalid; use pending, running, waiting, completed, failed, or cancelled."
            );
        }

        return $status;
    }

    /**
     * Determine if the status is terminal.
     */
    public function ended(): bool
    {
        return in_array($this, [self::Completed, self::Failed, self::Cancelled], true);
    }
}
