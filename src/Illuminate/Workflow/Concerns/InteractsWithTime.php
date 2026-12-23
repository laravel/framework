<?php

namespace Illuminate\Workflow\Concerns;

use Carbon\CarbonImmutable;
use DateInterval;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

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
        $from = $from === null ? $this->currentTime() : static::asTime($from);

        $time = match (true) {
            $delay instanceof DateTimeInterface => static::asTime($delay),
            $delay instanceof DateInterval => $from->add($delay),
            default => $from->addSeconds(max(0, $delay)),
        };

        if ($time->year > 9999 || (is_int($delay) && $time < $from)) {
            throw new InvalidArgumentException('Workflow delays must end before the year 10000.');
        }

        return $time;
    }

    /**
     * Convert a date value into a Carbon instance in the application's timezone.
     */
    protected static function asTime(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return Date::instance($value)->toImmutable()->setTimezone(date_default_timezone_get());
        }

        if (is_string($value) && $value !== '') {
            return Date::parse($value)->toImmutable();
        }

        return null;
    }

    /**
     * Convert a date value into a storable string in the application's timezone.
     */
    protected static function fromDateTime(?DateTimeInterface $value): ?string
    {
        return static::asTime($value)?->format('Y-m-d H:i:s.u');
    }
}
