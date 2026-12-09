<?php

namespace Illuminate\Workflow\Concerns;

use Carbon\CarbonImmutable;
use DateInterval;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;

trait InteractsWithTime
{
    /**
     * Get the current time.
     */
    protected function currentTime(): CarbonImmutable
    {
        return Date::now()->toImmutable();
    }

    /**
     * Resolve a delay or point in time relative to the current time.
     */
    protected function timeFrom(DateTimeInterface|DateInterval|int $delay, ?DateTimeInterface $from = null): CarbonImmutable
    {
        $from = $from === null ? $this->currentTime() : CarbonImmutable::instance($from);

        return match (true) {
            $delay instanceof DateTimeInterface => CarbonImmutable::instance($delay),
            $delay instanceof DateInterval => $from->add($delay),
            default => $from->addSeconds(max(0, $delay)),
        };
    }

    /**
     * Convert a stored date value into a Carbon instance.
     */
    protected static function asTime(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (is_string($value) && $value !== '') {
            return Date::parse($value)->toImmutable();
        }

        return null;
    }
}
