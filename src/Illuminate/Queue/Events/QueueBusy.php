<?php

namespace Illuminate\Queue\Events;

class QueueBusy
{
    /**
     * Create a new event instance.
     *
     * @param  string  $connectionName  The connection name.
     * @param  string  $queue  The queue name.
     * @param  int  $size  The size of the queue.
     * @param  int|null  $pending  The number of pending jobs.
     * @param  int|null  $delayed  The number of delayed jobs.
     * @param  int|null  $reserved  The number of reserved jobs.
     * @param  int|null  $oldestPending  The creation timestamp of the oldest pending job.
     */
    public function __construct(
        public $connectionName,
        public $queue,
        public $size,
        public $pending = null,
        public $delayed = null,
        public $reserved = null,
        public $oldestPending = null,
    ) {
    }
}
