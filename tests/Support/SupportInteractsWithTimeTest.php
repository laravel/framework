<?php

namespace Illuminate\Tests\Support;

use DateInterval;
use Illuminate\Support\Carbon;
use Illuminate\Support\InteractsWithTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SupportInteractsWithTimeTest extends TestCase
{
    use InteractsWithTime;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function testAvailableAtDefaultsToTheCurrentTime()
    {
        Carbon::setTestNow($now = Carbon::parse('2026-01-01 12:00:00'));

        $this->assertSame($now->getTimestamp(), $this->availableAt());
    }

    #[DataProvider('integerDelays')]
    public function testAvailableAtAddsAnIntegerDelayInSeconds(string $now, string $timezone, int $delay)
    {
        Carbon::setTestNow($now = Carbon::parse($now, $timezone));

        $this->assertSame($now->getTimestamp() + $delay, $this->availableAt($delay));
        $this->assertSame($now->copy()->addSeconds($delay)->getTimestamp(), $this->availableAt($delay));
    }

    public static function integerDelays(): array
    {
        return [
            'seconds' => ['2026-01-01 12:00:00', 'UTC', 30],
            'negative' => ['2026-01-01 12:00:00', 'UTC', -30],
            'days' => ['2026-01-01 12:00:00', 'UTC', 86400 * 30],
            'across spring forward' => ['2026-03-08 01:59:30', 'America/New_York', 3600],
            'across fall back' => ['2026-11-01 01:30:00', 'America/New_York', 7200],
            'half hour offset change' => ['2026-10-04 01:45:00', 'Australia/Lord_Howe', 1800],
        ];
    }

    public function testAvailableAtAcceptsADateTime()
    {
        Carbon::setTestNow(Carbon::parse('2026-01-01 12:00:00'));

        $date = Carbon::parse('2026-02-01 08:30:00');

        $this->assertSame($date->getTimestamp(), $this->availableAt($date));
    }

    public function testAvailableAtAcceptsADateInterval()
    {
        Carbon::setTestNow($now = Carbon::parse('2026-01-01 12:00:00'));

        $this->assertSame($now->getTimestamp() + 90, $this->availableAt(new DateInterval('PT90S')));
    }
}
