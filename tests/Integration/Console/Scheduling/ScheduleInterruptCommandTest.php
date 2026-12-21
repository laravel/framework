<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Orchestra\Testbench\TestCase;

final class ScheduleInterruptCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        Schedule::$interruptible = true;

        parent::tearDown();
    }

    public function testInterruptsCommandsStartedBeforeIt(): void
    {
        $schedule = $this->app->make(Schedule::class);
        $startedAt = Carbon::now();

        Carbon::setTestNow($startedAt->copy()->addSecond());

        $this->artisan('schedule:interrupt');

        $this->assertTrue($schedule->hasBeenInterruptedSince($startedAt));
        $this->assertFalse($schedule->hasBeenInterruptedSince(Carbon::now()->addSecond()));
    }

    public function testReadsTheTimestampAsStoresSuchAsRedisReturnIt(): void
    {
        $this->app['cache']->forever('illuminate:schedule:interrupt', (string) Carbon::now()->getTimestampMs());

        $this->assertTrue($this->app->make(Schedule::class)->hasBeenInterruptedSince(Carbon::now()->subSecond()));
    }

    public function testDoesNotInterruptWhenInterruptingIsDisabled(): void
    {
        $this->artisan('schedule:interrupt');

        Schedule::$interruptible = false;

        $this->assertFalse($this->app->make(Schedule::class)->hasBeenInterruptedSince(Carbon::now()->subMinute()));
    }

    public function testFailsWhenInterruptingIsDisabled(): void
    {
        Schedule::$interruptible = false;

        $this->artisan('schedule:interrupt')
            ->expectsOutputToContain('Schedule interrupting is currently disabled.')
            ->assertFailed();

        $this->assertNull($this->app['cache']->get('illuminate:schedule:interrupt'));
    }
}
