<?php

namespace Illuminate\Database\Query;

class IndexHint
{
    /**
     * Create a new index hint instance.
     *
     * @param  string  $type  The type of query hint.
     * @param  string  $index  The name of the index.
     */
    public function __construct(
        public $type,
        public $index,
    ) {
    }
}
