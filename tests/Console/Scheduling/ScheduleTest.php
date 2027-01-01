<?php

declare(strict_types=1);

namespace Illuminate\Tests\Console\Scheduling;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Console\Scheduling\SchedulingMutex;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Events\Dispatcher;
use Illuminate\Tests\Console\Fixtures\FakeEventMutex;
use Illuminate\Tests\Queue\Fixtures\JobToTestWithSchedule;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(Schedule::class)]
final class ScheduleTest extends TestCase
{
    use VerifiesDoubles;

    private Container $container;

    protected function setUp(): void
    {
        $this->container = new Container;
        Container::setInstance($this->container);
        $this->container->instance(EventMutex::class, new FakeEventMutex);
        $schedulingMutex = Double::for(SchedulingMutex::class);
        $this->container->instance(SchedulingMutex::class, $schedulingMutex);
    }

    #[DataProvider('jobHonoursDisplayNameIfMethodExistsProvider')]
    public function testJobHonoursDisplayNameIfMethodExists(object $job, string $jobName): void
    {
        $schedule = new Schedule();
        $scheduledJob = $schedule->job($job);
        $this->assertSame($jobName, $scheduledJob->description);
        $this->assertFalse($this->container->resolved(JobToTestWithSchedule::class));
    }

    public static function jobHonoursDisplayNameIfMethodExistsProvider(): array
    {
        $job = new class implements ShouldQueue
        {
            public function displayName(): string
            {
                return 'testJob-123';
            }
        };

        return [
            [new JobToTestWithSchedule, JobToTestWithSchedule::class],
            [$job, 'testJob-123'],
        ];
    }

    public function testJobIsNotInstantiatedIfSuppliedAsClassname(): void
    {
        $schedule = new Schedule();
        $scheduledJob = $schedule->job(JobToTestWithSchedule::class);
        $this->assertSame(JobToTestWithSchedule::class, $scheduledJob->description);
        $this->assertFalse($this->container->resolved(JobToTestWithSchedule::class));
    }

    public function testItCanFilterEventsByEnvironments(): void
    {
        $schedule = new Schedule();
        $schedule->job(JobToTestWithSchedule::class)->environments('production')->daily();
        $schedule->command('inspire')->environments(['staging', 'production'])->everyMinute();
        $schedule->command('foobar', ['a' => 'b'])->environments(['local', 'uat'])->everyMinute();
        $schedule->command('foobar')->hourly();

        $filteredEvents = $schedule->eventsForEnvironments(['production', 'staging']);

        $this->assertCount(3, $filteredEvents);

        $this->assertSame(JobToTestWithSchedule::class, $filteredEvents[0]->description);
        $this->assertSame(['production'], $filteredEvents[0]->environments);
        $this->assertSame('0 0 * * *', $filteredEvents[0]->expression);

        $this->assertMatchesRegularExpression('/artisan.*inspire$/', $filteredEvents[1]->command);
        $this->assertSame(['staging', 'production'], $filteredEvents[1]->environments);
        $this->assertSame('* * * * *', $filteredEvents[1]->expression);

        $this->assertMatchesRegularExpression('/artisan.*foobar$/', $filteredEvents[2]->command);
        $this->assertSame([], $filteredEvents[2]->environments);
        $this->assertSame('0 * * * *', $filteredEvents[2]->expression);
    }

    public function testItCanAddAttributesToEvents(): void
    {
        $schedule = new Schedule();

        $event = $schedule->command('inspire')
            ->withAttributes(['team' => 'platform'])
            ->withAttributes(['labels' => ['maintenance']]);

        $this->assertSame([
            'team' => 'platform',
            'labels' => ['maintenance'],
        ], $event->attributes);
    }

    public function testItCanAddAttributesToPendingEvents(): void
    {
        $schedule = new Schedule();

        $schedule->withAttributes(['team' => 'platform'])->command('inspire');
        $schedule->command('queue:work');

        $events = $schedule->events();

        $this->assertSame(['team' => 'platform'], $events[0]->attributes);
        $this->assertSame([], $events[1]->attributes);
    }

    public function testEventsDoNotRunOnOneServerByDefault(): void
    {
        $schedule = new Schedule();

        $schedule->command('inspire')->everyMinute();

        $this->assertFalse($schedule->events()[0]->onOneServer);
    }

    public function testEveryEventMayRunOnOneServer(): void
    {
        Schedule::alwaysOnOneServer();

        try {
            $schedule = new Schedule();

            $schedule->command('inspire')->everyMinute();
            $schedule->job(JobToTestWithSchedule::class)->daily();
            $schedule->call(fn (): null => null)->name('prune')->hourly();
            $schedule->call(fn (): null => null)->hourly();

            [$command, $job, $closure, $unnamedClosure] = $schedule->events();

            $this->assertTrue($command->onOneServer);
            $this->assertTrue($job->onOneServer);
            $this->assertTrue($closure->onOneServer);
            $this->assertFalse($unnamedClosure->onOneServer);
        } finally {
            Schedule::alwaysOnOneServer(false);
        }
    }

    public function testWhenTaskRunsLongerThan(): void
    {
        $this->container->instance(DispatcherContract::class, $events = new Dispatcher($this->container));

        $schedule = new Schedule();
        $task = $schedule->command('inspire');

        $called = false;

        $schedule->whenTaskRunsLongerThan(5, function () use (&$called): void {
            $called = true;
        });

        $events->dispatch(new ScheduledTaskFinished($task, 1.0));

        $this->assertFalse($called);

        $events->dispatch(new ScheduledTaskFinished($task, 10.0));

        $this->assertTrue($called);
    }

    public function testWhenTaskRunsLongerThanHandlesFailedTasks(): void
    {
        $this->container->instance(DispatcherContract::class, $events = new Dispatcher($this->container));

        $schedule = new Schedule();
        $task = $schedule->command('inspire');

        $called = false;

        $schedule->whenTaskRunsLongerThan(5, function () use (&$called): void {
            $called = true;
        });

        $events->dispatch(new ScheduledTaskFailed($task, new RuntimeException));

        $this->assertFalse($called);

        $events->dispatch(new ScheduledTaskFailed($task, new RuntimeException, 10.0));

        $this->assertTrue($called);
    }

    public function testWhenTaskRunsLongerThanHandlesForegroundCommandsFailingWithNonZeroExitCodeOnce(): void
    {
        $this->container->instance(DispatcherContract::class, $events = new Dispatcher($this->container));

        $schedule = new Schedule();
        $task = $schedule->command('inspire');

        $calls = 0;

        $schedule->whenTaskRunsLongerThan(5, function () use (&$calls): void {
            $calls++;
        });

        $task->exitCode = 1;

        $events->dispatch(new ScheduledTaskFinished($task, 10.0));
        $events->dispatch(new ScheduledTaskFailed($task, new RuntimeException, 10.0));

        $this->assertSame(1, $calls);
    }

    public function testWhenTaskRunsLongerThanHandlesBackgroundCommandsFailingWithNonZeroExitCode(): void
    {
        $this->container->instance(DispatcherContract::class, $events = new Dispatcher($this->container));

        $schedule = new Schedule();
        $task = $schedule->command('inspire')->runInBackground();

        $calls = 0;

        $schedule->whenTaskRunsLongerThan(5, function () use (&$calls): void {
            $calls++;
        });

        $task->exitCode = 1;

        $events->dispatch(new ScheduledTaskFinished($task, 10.0));

        $this->assertSame(1, $calls);
    }

    public function testWhenTaskRunsLongerThanHandlesBackgroundTasks(): void
    {
        $this->container->instance(DispatcherContract::class, $events = new Dispatcher($this->container));

        $schedule = new Schedule();
        $task = $schedule->command('inspire')->runInBackground();

        $called = false;

        $schedule->whenTaskRunsLongerThan(5, function () use (&$called): void {
            $called = true;
        });

        $events->dispatch(new ScheduledBackgroundTaskFinished($task, 1.0));

        $this->assertFalse($called);

        $events->dispatch(new ScheduledBackgroundTaskFinished($task, 10.0));

        $this->assertTrue($called);
    }
}
