<?php

declare(strict_types=1);

namespace Illuminate\Tests\Integration\Console;

use Illuminate\Bus\Queueable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\Events\UniqueJobSkipped;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\NullQueue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Orchestra\Testbench\TestCase;
use RuntimeException;

class UniqueJobSchedulingTest extends TestCase
{
    public function testJobsPushedToQueue(): void
    {
        Queue::fake();
        $this->dispatch(
            TestJob::class,
            TestJob::class,
            TestJob::class,
            TestJob::class
        );

        Queue::assertPushed(TestJob::class, 4);
    }

    public function testUniqueJobsPushedToQueue(): void
    {
        Queue::fake();
        $this->dispatch(
            UniqueTestJob::class,
            UniqueTestJob::class,
            UniqueTestJob::class,
            UniqueTestJob::class
        );

        Queue::assertPushed(UniqueTestJob::class, 1);
    }

    public function testUniqueJobSkippedEventIsDispatchedWhenUniqueJobIsSkipped(): void
    {
        Queue::fake();
        Event::fake([UniqueJobSkipped::class]);

        $this->dispatch(
            UniqueTestJob::class,
            UniqueTestJob::class
        );

        Queue::assertPushed(UniqueTestJob::class, 1);
        Event::assertDispatchedTimes(UniqueJobSkipped::class, 1);
    }

    public function testUniqueLockIsReleasedWhenPushingToTheQueueFails(): void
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

        $event = $this->app->make(Schedule::class)->job(UniqueTestJob::class, null, 'failing')->name('')->everyMinute();

        try {
            $event->run($this->app);
        } catch (RuntimeException) {
            //
        }

        Queue::fake();
        $this->dispatch(UniqueTestJob::class);

        Queue::assertPushed(UniqueTestJob::class, 1);
    }

    private function dispatch(...$jobs)
    {
        /** @var \Illuminate\Console\Scheduling\Schedule $scheduler */
        $scheduler = $this->app->make(Schedule::class);
        foreach ($jobs as $job) {
            $scheduler->job($job)->name('')->everyMinute();
        }
        $events = $scheduler->events();
        foreach ($events as $event) {
            $event->run($this->app);
        }
    }
}

class TestJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, Dispatchable;
}

class UniqueTestJob extends TestJob implements ShouldBeUnique
{
}
