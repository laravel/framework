<?php

namespace Illuminate\Workflow;

use DateInterval;
use DateTimeInterface;
use Illuminate\Workflow\Exceptions\WorkflowException;

class Inbox
{
    /**
     * How many times this inbox has been read during the advance.
     */
    protected int $reads = 0;

    /**
     * How many reads returned a value rather than timing out.
     */
    protected int $received = 0;

    /**
     * Create a new inbox for the given run and token.
     */
    public function __construct(
        protected Run $run,
        protected string $token,
    ) {
    }

    /**
     * Suspend the run until the inbox's next value arrives and return it.
     */
    public function next(): mixed
    {
        [$name, $number] = $this->nextRead();

        [$value] = $this->run->wait(Kind::Inbox, $name, $this->token, $number, null);

        return $value;
    }

    /**
     * Wait for the inbox's next value, giving up after the timeout.
     *
     * @return array{0: mixed, 1: bool}
     */
    public function nextWithin(DateTimeInterface|DateInterval|int $timeout): array
    {
        [$name, $number] = $this->nextRead();

        return $this->run->wait(Kind::Inbox, $name, $this->token, $number, $timeout);
    }

    /**
     * Get the journal name and value number for the next read.
     *
     * @return array{0: string, 1: int}
     */
    protected function nextRead(): array
    {
        if ($this->reads > 0) {
            $previous = $this->run->journalEntry(Kind::Inbox, $this->readName($this->reads));

            if ($previous !== null &&
                $previous->status === Status::Completed &&
                $previous->output !== null &&
                $previous->output !== '') {
                $this->received++;
            }
        }

        $this->reads++;

        if ($this->reads > Run::INBOX_READS) {
            throw new WorkflowException(
                "Inbox [{$this->token}] may not be read more than ".Run::INBOX_READS.' times by a single workflow run.'
            );
        }

        return [$this->readName($this->reads), $this->received + 1];
    }

    /**
     * Build the journal name for the given read number.
     */
    protected function readName(int $read): string
    {
        return "{$this->token} #{$read}";
    }
}
