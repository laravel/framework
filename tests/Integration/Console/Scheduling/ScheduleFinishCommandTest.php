<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

use function is_null;

class ScheduleFinishCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['__LARAVEL_SCHEDULE_STARTED_AT']);

        parent::tearDown();
    }

    public function testRuntimeIsIncludedInTheFinishedEvent(): void
    {
        Event::fake([ScheduledBackgroundTaskFinished::class]);

        $task = $this->app->make(Schedule::class)->exec('php -i')->runInBackground();

        $_SERVER['__LARAVEL_SCHEDULE_STARTED_AT'] = microtime(true) - 5;

        $this->artisan('schedule:finish', ['id' => $task->mutexName()]);

        Event::assertDispatched(fn (ScheduledBackgroundTaskFinished $event) => $event->runtime >= 5);
    }

    public function testRuntimeIsNullWhenTheStartTimeIsUnknown(): void
    {
        Event::fake([ScheduledBackgroundTaskFinished::class]);

        $task = $this->app->make(Schedule::class)->exec('php -i')->runInBackground();

        $this->artisan('schedule:finish', ['id' => $task->mutexName()]);

        Event::assertDispatched(fn (ScheduledBackgroundTaskFinished $event) => is_null($event->runtime));
    }
}
