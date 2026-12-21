<?php

namespace Illuminate\Database;

use RuntimeException;

class MultipleRecordsFoundException extends RuntimeException
{
    /**
     * Create a new exception instance.
     *
     * @param  int  $count  The number of records found.
     * @param  int  $code
     * @param  \Throwable|null  $previous
     */
    public function __construct(
        public $count,
        $code = 0,
        $previous = null,
    ) {
        parent::__construct("$count records were found.", $code, $previous);
    }

    /**
     * Get the number of records found.
     *
     * @return int
     */
    public function getCount()
    {
        return $this->count;
    }
}
