<?php

namespace Illuminate\Support;

use RuntimeException;

class MultipleItemsFoundException extends RuntimeException
{
    /**
     * Create a new exception instance.
     *
     * @param  int  $count  The number of items found.
     * @param  int  $code
     * @param  \Throwable|null  $previous
     */
    public function __construct(
        public $count,
        $code = 0,
        $previous = null,
    ) {
        parent::__construct("$count items were found.", $code, $previous);
    }

    /**
     * Get the number of items found.
     *
     * @return int
     */
    public function getCount()
    {
        return $this->count;
    }
}
