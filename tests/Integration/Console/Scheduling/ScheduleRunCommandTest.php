<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\CacheSchedulingMutex;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Console\Scheduling\ScheduledTaskSkipReason;
use Illuminate\Console\Scheduling\ScheduleRunCommand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use ReflectionMethod;
use ReflectionProperty;

use function is_float;

final class ScheduleRunCommandTest extends TestCase
{
    /**
     * @throws BindingResolutionException
     */
    public function test_failing_command_in_foreground_triggers_event(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        // Create a schedule and add the command
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->exec('exit 1')
            ->everyMinute();

        // Make sure it will run regardless of schedule
        $task->when(function (): bool {
            return true;
        });

        // Execute the scheduler
        $this->artisan('schedule:run');

        // Verify the event sequence
        Event::assertDispatched(ScheduledTaskStarting::class);
        Event::assertDispatched(ScheduledTaskFinished::class);
        Event::assertDispatched(ScheduledTaskFailed::class, function ($event) use ($task): bool {
            return $event->task === $task &&
                   $event->exception->getMessage() === 'Scheduled command [exit 1] failed with exit code [1].' &&
                   is_float($event->runtime);
        });
    }

    /**
     * @throws BindingResolutionException
     */
    public function test_failing_command_in_background_does_not_trigger_event(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        // Create a schedule and add the command
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->exec('exit 1')
            ->everyMinute()
            ->runInBackground();

        // Make sure it will run regardless of schedule
        $task->when(function (): bool {
            return true;
        });

        // Execute the scheduler
        $this->artisan('schedule:run');

        // Verify the event sequence
        Event::assertDispatched(ScheduledTaskStarting::class);
        Event::assertDispatched(ScheduledTaskFinished::class);
        Event::assertNotDispatched(ScheduledTaskFailed::class);
    }

    /**
     * @throws BindingResolutionException
     */
    public function test_successful_command_does_not_trigger_event(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        // Create a schedule and add the command
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->exec('exit 0')
            ->everyMinute();

        // Make sure it will run regardless of schedule
        $task->when(function (): bool {
            return true;
        });

        // Execute the scheduler
        $this->artisan('schedule:run');

        // Verify the event sequence
        Event::assertDispatched(ScheduledTaskStarting::class);
        Event::assertDispatched(ScheduledTaskFinished::class);
        Event::assertNotDispatched(ScheduledTaskFailed::class);
    }

    /**
     * @throws BindingResolutionException
     */
    public function test_command_with_no_explicit_return_does_not_trigger_event(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        // Create a schedule and add the command that just performs an action without explicit exit
        $schedule = $this->app->make(Schedule::class);
        $command = PHP_OS_FAMILY === 'Windows' ? 'cmd /c exit 0' : 'true';
        $task = $schedule->exec($command)
            ->everyMinute();

        // Make sure it will run regardless of schedule
        $task->when(function (): bool {
            return true;
        });

        // Execute the scheduler
        $this->artisan('schedule:run');

        // Verify the event sequence
        Event::assertDispatched(ScheduledTaskStarting::class);
        Event::assertDispatched(ScheduledTaskFinished::class);
        Event::assertNotDispatched(ScheduledTaskFailed::class);
    }

    /**
     * @throws BindingResolutionException
     */
    public function test_successful_command_in_background_does_not_trigger_event(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        // Create a schedule and add the command
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->exec('exit 0')
            ->everyMinute()
            ->runInBackground();

        // Make sure it will run regardless of schedule
        $task->when(function (): bool {
            return true;
        });

        // Execute the scheduler
        $this->artisan('schedule:run');

        // Verify the event sequence
        Event::assertDispatched(ScheduledTaskStarting::class);
        Event::assertDispatched(ScheduledTaskFinished::class);
        Event::assertNotDispatched(ScheduledTaskFailed::class);
    }

    public function test_overlapping_task_finished_event_indicates_skipped(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        $this->app->instance(EventMutex::class, new class implements EventMutex
        {
            public function create(\Illuminate\Console\Scheduling\Event $event): bool
            {
                return false;
            }

            public function exists(\Illuminate\Console\Scheduling\Event $event): bool
            {
                return false;
            }

            public function forget(\Illuminate\Console\Scheduling\Event $event): void
            {
                //
            }
        });

        $ran = false;
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->call(function () use (&$ran): void {
            $ran = true;
        })->name('test')->withoutOverlapping()->everyMinute();

        $this->artisan('schedule:run');

        Event::assertDispatched(ScheduledTaskStarting::class, function ($event) use ($task): bool {
            return $event->task === $task;
        });
        Event::assertDispatched(ScheduledTaskFinished::class, function ($event) use ($task): bool {
            return $event->task === $task &&
                   $event->task->skippedBecauseOverlapping === true;
        });
        Event::assertNotDispatched(ScheduledTaskFailed::class);
        $this->assertFalse($ran);
    }

    public function test_task_skipped_event_is_dispatched_when_task_ran_on_another_server(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskSkipped::class,
        ]);

        Carbon::setTestNow(Carbon::now()->startOfMinute());

        $ran = false;
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->call(function () use (&$ran): void {
            $ran = true;
        })->name('test')->onOneServer()->everyMinute();

        $this->app->make(CacheSchedulingMutex::class)->create($task, Carbon::now());

        $this->artisan('schedule:run');

        Event::assertDispatched(ScheduledTaskSkipped::class, function ($event) use ($task): bool {
            return $event->task === $task &&
                   $event->reason === ScheduledTaskSkipReason::RanOnAnotherServer;
        });
        Event::assertNotDispatched(ScheduledTaskStarting::class);
        Event::assertNotDispatched(ScheduledTaskFinished::class);
        $this->assertFalse($ran);
    }

    public function test_task_skipped_event_is_dispatched_when_condition_is_not_met(): void
    {
        Event::fake([ScheduledTaskSkipped::class]);

        $task = $this->app->make(Schedule::class)->call(fn (): null => null)->everyMinute()->when(fn (): bool => false);

        $this->artisan('schedule:run');

        Event::assertDispatched(ScheduledTaskSkipped::class, function ($event) use ($task): bool {
            return $event->task === $task &&
                   $event->reason === ScheduledTaskSkipReason::ConditionNotMet;
        });
    }

    public function test_one_server_option_uses_task_mutexes_and_respects_opt_outs(): void
    {
        Event::fake([ScheduledTaskStarting::class, ScheduledTaskSkipped::class]);

        Carbon::setTestNow(Carbon::now()->startOfMinute());

        $schedule = $this->app->make(Schedule::class);
        $command = $schedule->exec(PHP_OS_FAMILY === 'Windows' ? 'cmd /c exit 0' : 'true');
        $callback = $schedule->call(fn (): null => null)->name('named-callback');
        $unnamedCallback = $schedule->call(fn (): null => null);
        $optedOut = $schedule->call(fn (): null => null)->name('opted-out')->onOneServer()->onMultipleServers();

        $mutex = $this->app->make(CacheSchedulingMutex::class);

        foreach ([$command, $callback, $unnamedCallback, $optedOut] as $task) {
            $this->assertTrue($mutex->create($task, Carbon::now()));
        }

        $this->artisan('schedule:run', ['--one-server' => true])->assertSuccessful()->run();

        foreach ([$command, $callback] as $task) {
            Event::assertDispatched(ScheduledTaskSkipped::class, [
                'task' => $task,
                'reason' => ScheduledTaskSkipReason::RanOnAnotherServer,
            ]);
            Event::assertNotDispatched(ScheduledTaskStarting::class, ['task' => $task]);
        }

        foreach ([$unnamedCallback, $optedOut] as $task) {
            Event::assertDispatched(ScheduledTaskStarting::class, ['task' => $task]);
        }

        $this->artisan('schedule:run')->assertSuccessful()->run();

        Event::assertDispatched(ScheduledTaskStarting::class, ['task' => $command]);
        Event::assertDispatched(ScheduledTaskStarting::class, ['task' => $callback]);
    }

    public function test_schedule_runs_with_a_custom_signature_without_the_one_server_option(): void
    {
        Event::fake([ScheduledTaskFinished::class]);

        $this->app[Kernel::class]->registerCommand(new class extends ScheduleRunCommand
        {
            protected $signature = 'schedule:run {--whisper}';
        });

        $task = $this->app->make(Schedule::class)->call(fn (): null => null)->name('custom-signature');

        $this->artisan('schedule:run')->assertSuccessful()->run();

        Event::assertDispatched(ScheduledTaskFinished::class, ['task' => $task]);
    }

    /**
     * @throws BindingResolutionException
     */
    public function test_command_with_no_explicit_return_in_background_does_not_trigger_event(): void
    {
        Event::fake([
            ScheduledTaskStarting::class,
            ScheduledTaskFinished::class,
            ScheduledTaskFailed::class,
        ]);

        // Create a schedule and add the command that just performs an action without explicit exit
        $schedule = $this->app->make(Schedule::class);
        $task = $schedule->exec('true')
            ->everyMinute()
            ->runInBackground();

        // Make sure it will run regardless of schedule
        $task->when(function (): bool {
            return true;
        });

        // Execute the scheduler
        $this->artisan('schedule:run');

        // Verify the event sequence
        Event::assertDispatched(ScheduledTaskStarting::class);
        Event::assertDispatched(ScheduledTaskFinished::class);
        Event::assertNotDispatched(ScheduledTaskFailed::class);
    }

    public function test_repeat_events_does_not_mutate_started_at(): void
    {
        Carbon::setTestNow('2026-03-25 12:00:30');

        $command = new ScheduleRunCommand;
        $this->app->instance(ScheduleRunCommand::class, $command);

        $reflection = new ReflectionProperty($command, 'startedAt');
        $startedAt = $reflection->getValue($command);

        $originalTimestamp = $startedAt->getTimestamp();
        $originalMicro = $startedAt->micro;

        // Call repeatEvents with an empty collection so it exits immediately
        $reflection = new ReflectionMethod($command, 'repeatEvents');
        $command->setLaravel($this->app);

        // Set test time past the minute boundary so the while loop exits immediately
        Carbon::setTestNow('2026-03-25 12:01:01');
        $reflection->invoke($command, collect());

        // startedAt should not have been mutated to end of minute
        $startedAtAfter = (new ReflectionProperty($command, 'startedAt'))->getValue($command);
        $this->assertEquals($originalTimestamp, $startedAtAfter->getTimestamp());
        $this->assertEquals($originalMicro, $startedAtAfter->micro);
    }
}
