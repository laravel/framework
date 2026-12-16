<?php

namespace Illuminate\Console\Events;

use Illuminate\Console\Scheduling\Event;

class ScheduledBackgroundTaskFinished
{
    /**
     * Create a new event instance.
     *
     * @param  \Illuminate\Console\Scheduling\Event  $task  The scheduled event that ran.
     * @param  float|null  $runtime  The runtime of the scheduled event.
     */
    public function __construct(
        public Event $task,
        public ?float $runtime = null,
    ) {
    }
}
