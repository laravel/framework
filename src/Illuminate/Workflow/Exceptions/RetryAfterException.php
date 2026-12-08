<?php

namespace Illuminate\Workflow\Exceptions;

use DateTimeInterface;
use Throwable;

class RetryAfterException extends WorkflowException
{
    /**
     * Create a new retry-after failure.
     */
    public function __construct(
        Throwable $previous,
        public ?int $afterSeconds = null,
        public ?DateTimeInterface $at = null,
    ) {
        parent::__construct($previous->getMessage(), (int) $previous->getCode(), $previous);
    }
}
