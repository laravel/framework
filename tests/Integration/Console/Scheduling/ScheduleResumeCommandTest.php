<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use Illuminate\Console\Events\ScheduleResumed;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

final class ScheduleResumeCommandTest extends TestCase
{
    public function testDispatchesEvent(): void
    {
        Event::fake();

        $this->artisan('schedule:resume');

        Event::assertDispatched(ScheduleResumed::class);
    }
}
