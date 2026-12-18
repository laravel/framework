<?php

namespace Illuminate\Tests\Queue\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use function call_user_func;

class FakeSqsJobWithMessageGroup implements ShouldQueue
{
    use Queueable;

    protected static $messageGroupFactory;

    public function handle(): void
    {
        //
    }

    /**
     * Message group method called by SqsQueue.
     */
    public function messageGroup(): string
    {
        return static::$messageGroupFactory
            ? (string) call_user_func(static::$messageGroupFactory)
            : 'group-1';
    }

    /**
     * Set the callable that will be used to generate message groups.
     *
     * @return void
     */
    public static function createMessageGroupsUsing(?callable $factory = null): void
    {
        static::$messageGroupFactory = $factory;
    }

    /**
     * Indicate that message groups should be created normally and not using a custom factory.
     *
     * @return void
     */
    public static function createMessageGroupsNormally(): void
    {
        static::$messageGroupFactory = null;
    }
}
