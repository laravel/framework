<?php

namespace Illuminate\Database\Events;

class MigrationsEnded extends MigrationsEvent
{
    /**
     * Create a new event instance.
     *
     * @param  string  $method  The migration method that was invoked.
     * @param  array<string, mixed>  $options  The options provided when the migration method was invoked.
     * @param  float|null  $duration  The number of milliseconds all of the migrations took to run.
     */
    public function __construct(
        $method,
        array $options = [],
        public $duration = null,
    ) {
        parent::__construct($method, $options);
    }
}
