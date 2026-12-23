<?php

namespace Illuminate\Cache\Limiters;

use Illuminate\Support\Carbon;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

use function is_callable;

class ConcurrencyLimiter
{
    /**
     * Create a new concurrency limiter instance.
     *
     * @param  \Illuminate\Contracts\Cache\LockProvider  $store  The cache store instance.
     * @param  string  $name  The name of the limiter.
     * @param  int  $maxLocks  The allowed number of concurrent locks.
     * @param  int  $releaseAfter  The number of seconds a slot should be maintained.
     */
    public function __construct(
        protected $store,
        protected $name,
        protected $maxLocks,
        protected $releaseAfter,
    ) {
    }

    /**
     * Attempt to acquire the lock for the given number of seconds.
     *
     * @param  int  $timeout
     * @param  callable|null  $callback
     * @param  int  $sleep
     * @return mixed
     *
     * @throws \Illuminate\Cache\Limiters\LimiterTimeoutException
     * @throws \Throwable
     */
    public function block($timeout, $callback = null, $sleep = 250)
    {
        $starting = Carbon::now()->getTimestamp();

        $id = Str::random(20);

        while (! $slot = $this->acquire($id)) {
            if (Carbon::now()->getTimestamp() - $timeout >= $starting) {
                throw new LimiterTimeoutException;
            }

            Sleep::usleep($sleep * 1000);
        }

        if (is_callable($callback)) {
            try {
                return tap($callback(), function () use ($slot): void {
                    $this->release($slot);
                });
            } catch (Throwable $exception) {
                $this->release($slot);

                throw $exception;
            }
        }

        return true;
    }

    /**
     * Attempt to acquire a slot lock.
     *
     * @param  string  $id
     * @return \Illuminate\Contracts\Cache\Lock|false
     */
    protected function acquire($id)
    {
        for ($i = 1; $i <= $this->maxLocks; $i++) {
            $lock = $this->store->lock($this->name.$i, $this->releaseAfter, $id);

            if ($lock->acquire()) {
                return $lock;
            }
        }

        return false;
    }

    /**
     * Release the lock.
     *
     * @param  \Illuminate\Contracts\Cache\Lock  $lock
     * @return void
     */
    protected function release($lock)
    {
        $lock->release();
    }
}
