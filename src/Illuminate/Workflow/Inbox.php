<?php

namespace Illuminate\Workflow;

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
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public function next(): mixed
    {
        [$name, $number] = $this->nextRead();
        [$value, $ok] = $this->run->wait(Kind::Inbox, $name, $this->token, $number, false, 0);

        if (! $ok) {
            throw new WorkflowException(
                "The inbox read [{$name}] of the workflow has no timeout, but timed out: give it the timeout it had, with nextWithin."
            );
        }

        return $value;
    }

    /**
     * Wait up to the given number of seconds for the inbox's next value.
     *
     * @return array{0: mixed, 1: bool}
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowSuspended
     * @throws \Illuminate\Workflow\Exceptions\LeaseLostException
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
     */
    public function nextWithin(int $seconds): array
    {
        [$name, $number] = $this->nextRead();

        return $this->run->wait(Kind::Inbox, $name, $this->token, $number, true, $seconds);
    }

    /**
     * Get the journal name and value number for the next read.
     *
     * @return array{0: string, 1: int}
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowException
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
                "The workflow reads the inbox [{$this->token}] more than ".Run::INBOX_READS.' times: hand a long conversation to a new run.'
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
