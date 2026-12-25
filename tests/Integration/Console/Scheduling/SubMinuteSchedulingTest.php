<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Sleep;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class SubMinuteSchedulingTest extends TestCase
{
    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schedule = $this->app->make(Schedule::class);
    }

    public function test_it_doesnt_wait_for_sub_minute_events_when_nothing_is_scheduled(): void
    {
        Carbon::setTestNow(Carbon::now()->startOfMinute());
        Sleep::fake();

        $this->artisan('schedule:run')
            ->expectsOutputToContain('No scheduled commands are ready to run.');

        Sleep::assertNeverSlept();
    }

    public function test_it_doesnt_wait_for_sub_minute_events_when_none_are_scheduled(): void
    {
        $this->schedule
            ->call(fn (): bool => true)
            ->everyMinute();

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        Sleep::fake();

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertNeverSlept();
    }

    #[DataProvider('frequencyProvider')]
    public function test_it_runs_sub_minute_callbacks($frequency, $expectedRuns): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->{$frequency}();

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        Sleep::fake();
        Sleep::whenFakingSleep(fn ($duration) => Carbon::setTestNow(Carbon::now()->add($duration)));

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals($expectedRuns, $runs);
    }

    public function test_it_runs_multiple_sub_minute_callbacks(): void
    {
        $everySecondRuns = 0;
        $this->schedule->call(function () use (&$everySecondRuns): void {
            $everySecondRuns++;
        })->everySecond();

        $everyThirtySecondsRuns = 0;
        $this->schedule->call(function () use (&$everyThirtySecondsRuns): void {
            $everyThirtySecondsRuns++;
        })->everyThirtySeconds();

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        Sleep::fake();
        Sleep::whenFakingSleep(fn ($duration) => Carbon::setTestNow(Carbon::now()->add($duration)));

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(60, $everySecondRuns);
        $this->assertEquals(2, $everyThirtySecondsRuns);
    }

    public function test_sub_minute_scheduling_can_be_interrupted(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond();

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        $startedAt = Carbon::now();
        Sleep::fake();
        Sleep::whenFakingSleep(function ($duration) use ($startedAt): void {
            Carbon::setTestNow(Carbon::now()->add($duration));

            if ($startedAt->diffInSeconds() >= 30) {
                $this->artisan('schedule:interrupt')
                    ->expectsOutputToContain('Broadcasting schedule interrupt signal.');
            }
        });

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(300);
        $this->assertEquals(30, $runs);
        $this->assertEquals(30, $startedAt->diffInSeconds(Carbon::now()));
    }

    public function test_sub_minute_events_stop_for_the_rest_of_the_minute_once_maintenance_mode_is_enabled(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond();

        Config::set('app.maintenance.driver', 'cache');
        Config::set('app.maintenance.store', 'array');
        Carbon::setTestNow(Carbon::now()->startOfMinute());
        $startedAt = Carbon::now();
        Sleep::fake();
        Sleep::whenFakingSleep(function ($duration) use ($startedAt): void {
            Carbon::setTestNow(Carbon::now()->add($duration));

            if ($startedAt->diffInSeconds() >= 30 && ! $this->app->isDownForMaintenance()) {
                $this->artisan('down');
            }

            if ($startedAt->diffInSeconds() >= 40 && $this->app->isDownForMaintenance()) {
                $this->artisan('up');
            }
        });

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(30, $runs);
    }

    public function test_sub_minute_events_can_be_run_in_maintenance_mode(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond()->evenInMaintenanceMode();

        Config::set('app.maintenance.driver', 'cache');
        Config::set('app.maintenance.store', 'array');
        Carbon::setTestNow(Carbon::now()->startOfMinute());
        $startedAt = Carbon::now();
        Sleep::fake();
        Sleep::whenFakingSleep(function ($duration) use ($startedAt): void {
            Carbon::setTestNow(Carbon::now()->add($duration));

            if (Carbon::now()->diffInSeconds($startedAt) >= 30 && ! $this->app->isDownForMaintenance()) {
                $this->artisan('down');
            }
        });

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(60, $runs);
    }

    public function test_sub_minute_events_can_be_run_when_schedule_is_paused(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond()->evenWhenPaused();

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        $startedAt = Carbon::now();
        Sleep::fake();
        Sleep::whenFakingSleep(function ($duration) use ($startedAt): void {
            Carbon::setTestNow(Carbon::now()->add($duration));

            if ($startedAt->diffInSeconds() >= 30 && ! Cache::has('illuminate:schedule:paused')) {
                $this->artisan('schedule:pause');
            }
        });

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(60, $runs);
    }

    public function test_sub_minute_events_stop_for_the_rest_of_the_minute_once_schedule_is_paused(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond();

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        $startedAt = Carbon::now();
        Sleep::fake();
        Sleep::whenFakingSleep(function ($duration) use ($startedAt): void {
            Carbon::setTestNow(Carbon::now()->add($duration));

            if ($startedAt->diffInSeconds() >= 30 && ! Cache::has('illuminate:schedule:paused')) {
                $this->artisan('schedule:pause');
            }
        });

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(30, $runs);
    }

    public function test_sub_minute_scheduling_respects_filters(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond()->when(fn (): bool => Carbon::now()->second % 2 === 0);

        Carbon::setTestNow(Carbon::now()->startOfMinute());
        Sleep::fake();
        Sleep::whenFakingSleep(fn ($duration) => Carbon::setTestNow(Carbon::now()->add($duration)));

        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [Callback]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(30, $runs);
    }

    public function test_sub_minute_scheduling_can_run_on_one_server(): void
    {
        $runs = 0;
        $this->schedule->call(function () use (&$runs): void {
            $runs++;
        })->everySecond()->name('test')->onOneServer();

        $startedAt = Carbon::now()->startOfMinute();
        Carbon::setTestNow($startedAt);
        Sleep::fake();
        Sleep::whenFakingSleep(fn ($duration) => Carbon::setTestNow(Carbon::now()->add($duration)));

        $this->app->instance(Schedule::class, clone $this->schedule);
        $this->artisan('schedule:run')
            ->expectsOutputToContain('Running [test]');

        Sleep::assertSleptTimes(600);
        $this->assertEquals(60, $runs);

        // Fake a second server running at the same minute.
        Carbon::setTestNow($startedAt);

        $this->app->instance(Schedule::class, clone $this->schedule);
        $this->artisan('schedule:run')
            ->expectsOutputToContain('Skipping [test]');

        Sleep::assertSleptTimes(1200);
        $this->assertEquals(60, $runs);
    }

    public function test_sub_minute_scheduling_respects_one_server_option(): void
    {
        $startedAt = Carbon::now()->startOfMinute()->addSeconds(57);
        Carbon::setTestNow($startedAt);
        Sleep::fake();
        Sleep::whenFakingSleep(fn ($duration) => Carbon::setTestNow(Carbon::now()->add($duration)));

        $singleServerRuns = 0;
        $this->schedule->call(function () use (&$singleServerRuns): void {
            $singleServerRuns++;
        })->name('single-server')->everySecond();

        $multiServerRuns = 0;
        $this->schedule->call(function () use (&$multiServerRuns): void {
            $multiServerRuns++;
        })->name('multiple-servers')->everySecond()->onMultipleServers();

        $this->app->instance(Schedule::class, clone $this->schedule);
        $this->artisan('schedule:run', ['--one-server' => true])->assertSuccessful()->run();

        $this->assertSame(3, $singleServerRuns);
        $this->assertSame(3, $multiServerRuns);

        Carbon::setTestNow($startedAt);

        $this->app->instance(Schedule::class, clone $this->schedule);
        $this->artisan('schedule:run', ['--one-server' => true])->assertSuccessful()->run();

        $this->assertSame(3, $singleServerRuns);
        $this->assertSame(6, $multiServerRuns);
    }

    public static function frequencyProvider(): array
    {
        return [
            'everySecond' => ['everySecond', 60],
            'everyTwoSeconds' => ['everyTwoSeconds', 30],
            'everyFiveSeconds' => ['everyFiveSeconds', 12],
            'everyTenSeconds' => ['everyTenSeconds', 6],
            'everyFifteenSeconds' => ['everyFifteenSeconds', 4],
            'everyTwentySeconds' => ['everyTwentySeconds', 3],
            'everyThirtySeconds' => ['everyThirtySeconds', 2],
        ];
    }
}
