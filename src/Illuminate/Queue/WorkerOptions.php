<?php

namespace Illuminate\Queue;

class WorkerOptions
{
    /**
     * Create a new worker options instance.
     *
     * @param  string  $name  The name of the worker.
     * @param  int|int[]  $backoff  The number of seconds to wait before retrying a job that encountered an uncaught exception.
     * @param  int|string  $memory  The maximum amount of RAM the worker may consume.
     * @param  int  $timeout  The maximum number of seconds a child worker may run.
     * @param  int  $sleep  The number of seconds to wait in between polling the queue.
     * @param  int  $maxTries  The maximum number of times a job may be attempted.
     * @param  bool  $force  Indicates if the worker should run in maintenance mode.
     * @param  bool  $stopWhenEmpty  Indicates if the worker should stop when the queue is empty.
     * @param  int  $maxJobs  The maximum number of jobs to run.
     * @param  int  $maxTime  The maximum number of seconds a worker may live.
     * @param  int  $rest  The number of seconds to rest between jobs.
     * @param  int  $stopWhenEmptyFor  The number of seconds to wait for a job before stopping.
     */
    public function __construct(
        public $name = 'default',
        public $backoff = 0,
        public $memory = 128,
        public $timeout = 60,
        public $sleep = 3,
        public $maxTries = 1,
        public $force = false,
        public $stopWhenEmpty = false,
        public $maxJobs = 0,
        public $maxTime = 0,
        public $rest = 0,
        public $stopWhenEmptyFor = 0,
    ) {
    }
}
