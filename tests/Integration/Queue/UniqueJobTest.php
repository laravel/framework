<?php

namespace Illuminate\Tests\Integration\Queue;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Bus\UniqueLock;
use Illuminate\Container\Container;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\Events\UniqueJobSkipped;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\NullQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\Factories\UserFactory;
use RuntimeException;

#[WithMigration]
#[WithMigration('cache')]
#[WithMigration('queue')]
class UniqueJobTest extends QueueTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'database');
    }

    public function testUniqueJobsAreNotDispatched()
    {
        Bus::fake();

        UniqueTestJob::dispatch();
        $this->runQueueWorkerCommand(['--once' => true]);
        Bus::assertDispatched(UniqueTestJob::class);

        $this->assertFalse(
            $this->app->get(Cache::class)->lock($this->getLockKey(UniqueTestJob::class), 10)->get()
        );

        Bus::assertDispatchedTimes(UniqueTestJob::class);
        UniqueTestJob::dispatch();
        $this->runQueueWorkerCommand(['--once' => true]);
        Bus::assertDispatchedTimes(UniqueTestJob::class);

        $this->assertFalse(
            $this->app->get(Cache::class)->lock($this->getLockKey(UniqueTestJob::class), 10)->get()
        );
    }

    public function testUniqueJobEmitsUniqueJobSkippedEventWhenAlreadyAcquired()
    {
        Bus::fake();

        $skipped = [];

        Event::listen(UniqueJobSkipped::class, function ($event) use (&$skipped): void {
            $skipped[] = $event->job;
        });

        UniqueTestJob::dispatch();

        $this->assertSame([], $skipped);

        UniqueTestJob::dispatch();

        $this->assertCount(1, $skipped);
        $this->assertInstanceOf(UniqueTestJob::class, $skipped[0]);
    }

    public function testUniqueJobWithViaDispatched()
    {
        Bus::fake();

        UniqueViaJob::dispatch();
        Bus::assertDispatched(UniqueViaJob::class);
    }

    public function testLockIsReleasedForSuccessfulJobs()
    {
        UniqueTestJob::$handled = false;
        dispatch($job = new UniqueTestJob);
        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testLockIsReleasedForFailedJobs()
    {
        UniqueTestFailJob::$handled = false;

        $this->expectException(Exception::class);

        try {
            dispatch_sync($job = new UniqueTestFailJob);
        } finally {
            $this->assertTrue($job::$handled);
            $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
        }
    }

    public function testLockIsNotReleasedForJobRetries()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        UniqueTestRetryJob::$handled = false;

        dispatch($job = new UniqueTestRetryJob);

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        UniqueTestRetryJob::$handled = false;
        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testLockIsNotReleasedForJobReleases()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        UniqueTestReleasedJob::$handled = false;
        dispatch($job = new UniqueTestReleasedJob);

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        UniqueTestReleasedJob::$handled = false;
        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertFalse($job::$handled);
        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testLockCanBeReleasedBeforeProcessing()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        UniqueUntilStartTestJob::$handled = false;

        dispatch($job = new UniqueUntilStartTestJob);

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testRetryOfUniqueUntilProcessingJobDoesNotReleaseSubsequentLock()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        dispatch($job = new UniqueUntilProcessingRetryJob);

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 60)->get());

        UniqueUntilProcessingRetryJob::$handled = false;
        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($job::$handled);
        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testRetryOfOwnerlessUniqueUntilProcessingJobDoesNotReleaseSubsequentLock()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        dispatch($job = new OwnerlessUniqueUntilProcessingRetryJob);

        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 60)->get());

        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testLockIsReleasedOnModelNotFoundException()
    {
        UniqueTestSerializesModelsJob::$handled = false;

        /** @var \Illuminate\Foundation\Auth\User */
        $user = UserFactory::new()->create();
        $job = new UniqueTestSerializesModelsJob($user);

        $this->expectException(ModelNotFoundException::class);

        try {
            $user->delete();
            dispatch($job);
            $this->runQueueWorkerCommand(['--once' => true]);
            unserialize(serialize($job));
        } finally {
            $this->assertFalse($job::$handled);
            $this->assertModelMissing($user);
            $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
        }
    }

    public function testModelNotFoundExceptionDoesNotReleaseSubsequentLock()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        /** @var \Illuminate\Foundation\Auth\User */
        $user = UserFactory::new()->create();
        $job = new UniqueTestSerializesModelsJob($user);
        $cache = $this->app->get(Cache::class);
        $lock = new UniqueLock($cache);

        dispatch($job);

        $lock->release($job);

        $replacement = new UniqueTestSerializesModelsJob($user);
        $this->assertTrue($lock->acquire($replacement));

        $user->delete();
        $this->runQueueWorkerCommand(['--once' => true]);

        $this->assertFalse($cache->lock($this->getLockKey($job), 10)->get());

        $lock->release($replacement);
    }

    public function testLockIsReleasedWhenFailedJobCannotBeUnserialized()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        UniqueTestUnserializeFailJob::$failOnUnserialize = false;

        $job = new UniqueTestUnserializeFailJob;

        dispatch($job);

        UniqueTestUnserializeFailJob::$failOnUnserialize = true;

        try {
            $this->runQueueWorkerCommand(['--once' => true]);
        } finally {
            UniqueTestUnserializeFailJob::$failOnUnserialize = false;
        }

        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testFailedJobThatCannotBeUnserializedDoesNotReleaseSubsequentLock()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        UniqueTestUnserializeFailJob::$failOnUnserialize = false;

        $job = new UniqueTestUnserializeFailJob;
        $cache = $this->app->get(Cache::class);
        $lock = new UniqueLock($cache);

        dispatch($job);

        $lock->release($job);

        $replacement = new UniqueTestUnserializeFailJob;
        $this->assertTrue($lock->acquire($replacement));

        UniqueTestUnserializeFailJob::$failOnUnserialize = true;

        try {
            $this->runQueueWorkerCommand(['--once' => true]);
        } finally {
            UniqueTestUnserializeFailJob::$failOnUnserialize = false;
        }

        $this->assertFalse($cache->lock($this->getLockKey($job), 10)->get());

        $lock->release($replacement);
    }

    public function testQueueFakeReleasesUniqueJobLocksBetweenFakes()
    {
        Queue::fake();

        UniqueTestJob::dispatch();
        Queue::assertPushed(UniqueTestJob::class);

        Queue::fake();

        UniqueTestJob::dispatch();
        Queue::assertPushed(UniqueTestJob::class);
    }

    public function testQueueFakeForReleasesUniqueJobLocks()
    {
        Queue::fakeFor(function (): void {
            UniqueTestJob::dispatch();
            Queue::assertPushed(UniqueTestJob::class);
        });

        $this->assertTrue(
            $this->app->get(Cache::class)->lock($this->getLockKey(UniqueTestJob::class), 10)->get()
        );
    }

    public function testQueueFakeReleasesUniqueListenerLocksBetweenFakes()
    {
        Event::listen(UniqueTestEvent::class, UniqueTestListener::class);

        Queue::fake();

        event(new UniqueTestEvent);
        $this->assertCount(1, Queue::listenersPushed(UniqueTestListener::class));

        Queue::fake();

        event(new UniqueTestEvent);
        $this->assertCount(1, Queue::listenersPushed(UniqueTestListener::class));
    }

    public function testQueueFakeForReleasesUniqueListenerLocks()
    {
        Event::listen(UniqueTestEvent::class, UniqueTestListener::class);

        Queue::fakeFor(function (): void {
            event(new UniqueTestEvent);
            $this->assertCount(1, Queue::listenersPushed(UniqueTestListener::class));
        });

        Queue::fake();

        event(new UniqueTestEvent);
        $this->assertCount(1, Queue::listenersPushed(UniqueTestListener::class));
    }

    public function testQueueFakeExceptForReleasesUniqueJobLocks()
    {
        Queue::fakeExceptFor(function (): void {
            UniqueTestJob::dispatch();
            Queue::assertPushed(UniqueTestJob::class);
        });

        $this->assertTrue(
            $this->app->get(Cache::class)->lock($this->getLockKey(UniqueTestJob::class), 10)->get()
        );
    }

    public function testQueueFakePreservesUniqueJobLockWithinTest()
    {
        Queue::fake();

        UniqueTestJob::dispatch();
        UniqueTestJob::dispatch();

        Queue::assertPushedTimes(UniqueTestJob::class, 1);
    }

    public function testRolledBackPushDoesNotReleaseAnotherDispatchesUniqueLock()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        dispatch($job = new UniqueTestAfterCommitJob);

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());

        try {
            DB::transaction(function () {
                Queue::push(new UniqueTestAfterCommitJob);

                throw new Exception('Rollback.');
            });
        } catch (Exception) {
            //
        }

        $this->assertFalse($this->app->get(Cache::class)->lock($this->getLockKey($job), 10)->get());
    }

    public function testRolledBackQueuedListenerReleasesItsUniqueLock()
    {
        $this->markTestSkippedWhenUsingSyncQueueDriver();

        $this->app['config']->set('cache.default', 'array');

        Event::listen(UniqueTestEvent::class, UniqueTestAfterCommitListener::class);

        $size = Queue::size();

        try {
            DB::transaction(function () {
                event(new UniqueTestEvent);

                throw new Exception('Rollback.');
            });
        } catch (Exception) {
            //
        }

        event(new UniqueTestEvent);

        $this->assertSame($size + 1, Queue::size());
    }

    public function testLockIsReleasedWhenPushingToTheQueueFails()
    {
        Queue::extend('failing', fn (): object => new class implements ConnectorInterface
        {
            public function connect(array $config)
            {
                return new class extends NullQueue
                {
                    public function push($job, $data = '', $queue = null): never
                    {
                        throw new RuntimeException('Queue unavailable.');
                    }
                };
            }
        });

        $this->app['config']->set('queue.connections.failing', ['driver' => 'failing']);

        try {
            dispatch(new UniqueTestJob)->onConnection('failing');
        } catch (RuntimeException) {
            //
        }

        $this->assertTrue($this->app->get(Cache::class)->lock($this->getLockKey(UniqueTestJob::class), 10)->get());
    }

    public function testListenerLockIsReleasedWhenPushingToTheQueueFails()
    {
        Queue::extend('failing', fn (): object => new class implements ConnectorInterface
        {
            public function connect(array $config)
            {
                return new class extends NullQueue
                {
                    public function push($job, $data = '', $queue = null): never
                    {
                        throw new RuntimeException('Queue unavailable.');
                    }
                };
            }
        });

        $this->app['config']->set('queue.connections.failing', ['driver' => 'failing']);

        Event::listen(UniqueTestEvent::class, UniqueTestFailingPushListener::class);

        try {
            event(new UniqueTestEvent);

            $this->fail('Expected pushing the listener to fail.');
        } catch (RuntimeException $e) {
            $this->assertSame('Queue unavailable.', $e->getMessage());
        }

        $lockKey = 'laravel_unique_job:'.hash('xxh128', UniqueTestFailingPushListener::class).':';

        $this->assertTrue($this->app->get(Cache::class)->lock($lockKey, 10)->get());
    }

    protected function getLockKey($job): string
    {
        return 'laravel_unique_job:'.(is_string($job) ? $job : $job::class).':';
    }

    public function testLockUsesDisplayNameWhenAvailable()
    {
        Bus::fake();

        $lockKey = 'laravel_unique_job:'.hash('xxh128', 'App\\Actions\\UniqueTestAction').':';

        dispatch(new UniqueTestJobWithDisplayName);
        $this->runQueueWorkerCommand(['--once' => true]);
        Bus::assertDispatched(UniqueTestJobWithDisplayName::class);

        $this->assertFalse(
            $this->app->get(Cache::class)->lock($lockKey, 10)->get()
        );

        Bus::assertDispatchedTimes(UniqueTestJobWithDisplayName::class);
        dispatch(new UniqueTestJobWithDisplayName);
        $this->runQueueWorkerCommand(['--once' => true]);
        Bus::assertDispatchedTimes(UniqueTestJobWithDisplayName::class);

        $this->assertFalse(
            $this->app->get(Cache::class)->lock($lockKey, 10)->get()
        );
    }

    public function testUniqueLockCreatesKeyWithClassName()
    {
        $this->assertSame(
            'laravel_unique_job:'.UniqueTestJob::class.':',
            UniqueLock::getKey(new UniqueTestJob)
        );
    }

    public function testUniqueLockCreatesKeyWithIdAndClassName()
    {
        $this->assertSame(
            'laravel_unique_job:'.UniqueIdTestJob::class.':unique-id-1',
            UniqueLock::getKey(new UniqueIdTestJob)
        );
    }

    public function testUniqueLockCreatesKeyWithDisplayNameWhenAvailable()
    {
        $this->assertSame(
            'laravel_unique_job:'.hash('xxh128', 'App\\Actions\\UniqueTestAction').':unique-id-2',
            UniqueLock::getKey(new UniqueIdTestJobWithDisplayName)
        );
    }

    public function testUniqueLockCreatesKeyWithIdAndDisplayNameWhenAvailable()
    {
        $this->assertSame(
            'laravel_unique_job:'.hash('xxh128', 'App\\Actions\\UniqueTestAction').':unique-id-2',
            UniqueLock::getKey(new UniqueIdTestJobWithDisplayName)
        );
    }
}

class UniqueTestJob implements ShouldQueue, ShouldBeUnique
{
    use InteractsWithQueue, Queueable, Dispatchable;

    public static $handled = false;

    public function handle()
    {
        static::$handled = true;
    }
}

class UniqueTestFailJob implements ShouldQueue, ShouldBeUnique
{
    use InteractsWithQueue, Queueable, Dispatchable;

    public $tries = 1;

    public static $handled = false;

    public function handle()
    {
        static::$handled = true;

        throw new Exception;
    }
}

class UniqueTestUnserializeFailJob extends UniqueTestJob
{
    public $tries = 1;

    public static $failOnUnserialize = false;

    public function __wakeup()
    {
        if (static::$failOnUnserialize) {
            throw new RuntimeException('Database connection lost while restoring the job.');
        }
    }
}

class UniqueTestReleasedJob extends UniqueTestFailJob
{
    public $tries = 1;

    public function handle()
    {
        static::$handled = true;

        $this->release();
    }
}

class UniqueTestRetryJob extends UniqueTestFailJob
{
    public $tries = 2;
}

class UniqueUntilStartTestJob extends UniqueTestJob implements ShouldBeUniqueUntilProcessing
{
    public $tries = 2;
}

class UniqueUntilProcessingRetryJob implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use InteractsWithQueue, Queueable, Dispatchable;

    public $tries = 2;

    public static $handled = false;

    public function handle()
    {
        static::$handled = true;

        if ($this->attempts() === 1) {
            throw new Exception('First attempt failure.');
        }
    }
}

class OwnerlessUniqueUntilProcessingRetryJob implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use InteractsWithQueue, Dispatchable;

    public $tries = 2;

    public function handle()
    {
        if ($this->attempts() === 1) {
            throw new Exception('First attempt failure.');
        }
    }
}

class UniqueTestSerializesModelsJob extends UniqueTestJob
{
    use SerializesModels;

    public $deleteWhenMissingModels = true;

    public function __construct(public User $user)
    {
    }
}

class UniqueViaJob extends UniqueTestJob
{
    public function uniqueVia(): Cache
    {
        return Container::getInstance()->make(Cache::class);
    }
}

class UniqueIdTestJob extends UniqueTestJob
{
    public function uniqueId(): string
    {
        return 'unique-id-1';
    }
}

class UniqueTestJobWithDisplayName extends UniqueTestJob
{
    public function displayName(): string
    {
        return 'App\\Actions\\UniqueTestAction';
    }
}

class UniqueIdTestJobWithDisplayName extends UniqueTestJob
{
    public function uniqueId(): string
    {
        return 'unique-id-2';
    }

    public function displayName(): string
    {
        return 'App\\Actions\\UniqueTestAction';
    }
}

class UniqueTestAfterCommitJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct()
    {
        $this->afterCommit = true;
    }

    public function handle()
    {
        //
    }
}

class UniqueTestEvent
{
    //
}

class UniqueTestListener implements ShouldQueue, ShouldBeUnique
{
    public function uniqueId(): string
    {
        return 'unique-id-1';
    }

    public function handle(UniqueTestEvent $event)
    {
        //
    }
}

class UniqueTestAfterCommitListener implements ShouldQueueAfterCommit, ShouldBeUnique
{
    public function handle(UniqueTestEvent $event)
    {
        //
    }
}

class UniqueTestFailingPushListener implements ShouldQueue, ShouldBeUnique
{
    public $connection = 'failing';

    public function handle(UniqueTestEvent $event)
    {
        //
    }
}
