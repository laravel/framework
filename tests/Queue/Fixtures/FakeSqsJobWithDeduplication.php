<?php

namespace Illuminate\Tests\Queue\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use function call_user_func;
use function func_get_args;

class FakeSqsJobWithDeduplication implements ShouldQueue
{
    use Queueable;

    protected static $deduplicationIdFactory;

    public function handle(): void
    {
        //
    }

    /**
     * Deduplication ID method called by SqsQueue.
     *
     * @param  string  $payload
     * @param  string  $queue
     */
    public function deduplicationId($payload, $queue): string
    {
        return static::$deduplicationIdFactory
            ? (string) call_user_func(static::$deduplicationIdFactory, $payload, $queue)
            : hash('sha256', json_encode(func_get_args()));
    }

    /**
     * Set the callable that will be used to generate deduplication IDs.
     *
     * @return void
     */
    public static function createDeduplicationIdsUsing(?callable $factory = null): void
    {
        static::$deduplicationIdFactory = $factory;
    }

    /**
     * Indicate that deduplication IDs should be created normally and not using a custom factory.
     *
     * @return void
     */
    public static function createDeduplicationIdsNormally(): void
    {
        static::$deduplicationIdFactory = null;
    }
}
