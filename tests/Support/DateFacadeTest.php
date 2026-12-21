<?php

namespace Illuminate\Tests\Support;

use Carbon\CarbonImmutable;
use Carbon\Factory;
use DateTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\DateFactory;
use Illuminate\Support\Facades\Date;
use Illuminate\Tests\Support\Fixtures\CustomDateClass;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DateFacadeTest extends TestCase
{
    protected function tearDown(): void
    {
        DateFactory::use(Carbon::class);
    }

    protected static function assertBetweenStartAndNow($start, $actual): void
    {
        self::assertThat(
            $actual,
            static::logicalAnd(
                static::greaterThanOrEqual($start),
                static::lessThanOrEqual(Carbon::now()->getTimestamp())
            )
        );
    }

    public function testUseClosure(): void
    {
        $start = Carbon::now()->getTimestamp();
        $this->assertInstanceOf(Carbon::class, Date::now());
        self::assertBetweenStartAndNow($start, Date::now()->getTimestamp());
        DateFactory::use(function (Carbon $date): DateTime {
            return new DateTime($date->format('Y-m-d H:i:s.u'), $date->getTimezone());
        });
        $start = Carbon::now()->getTimestamp();
        $this->assertInstanceOf(DateTime::class, Date::now());
        self::assertBetweenStartAndNow($start, Date::now()->getTimestamp());
    }

    public function testUseClassName(): void
    {
        $start = Carbon::now()->getTimestamp();
        $this->assertInstanceOf(Carbon::class, Date::now());
        self::assertBetweenStartAndNow($start, Date::now()->getTimestamp());
        DateFactory::use(DateTime::class);
        $start = Carbon::now()->getTimestamp();
        $this->assertInstanceOf(DateTime::class, Date::now());
        self::assertBetweenStartAndNow($start, Date::now()->getTimestamp());
    }

    public function testCarbonImmutable(): void
    {
        DateFactory::use(CarbonImmutable::class);
        $this->assertInstanceOf(CarbonImmutable::class, Date::now());
        DateFactory::use(Carbon::class);
        $this->assertInstanceOf(Carbon::class, Date::now());
        DateFactory::use(function (Carbon $date) {
            return $date->toImmutable();
        });
        $this->assertInstanceOf(CarbonImmutable::class, Date::now());
        DateFactory::use(function ($date) {
            return $date;
        });
        $this->assertInstanceOf(Carbon::class, Date::now());

        DateFactory::use(new Factory([
            'locale' => 'fr',
        ]));
        $this->assertSame('fr', Date::now()->locale);
        DateFactory::use(Carbon::class);
        $this->assertSame('en', Date::now()->locale);
        DateFactory::use(CustomDateClass::class);
        $this->assertInstanceOf(CustomDateClass::class, Date::now());
        $this->assertInstanceOf(Carbon::class, Date::now()->getOriginal());
        DateFactory::use(Carbon::class);
    }

    public function testUseInvalidHandler(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DateFactory::use(42);
    }

    public function testMacro(): void
    {
        Date::macro('returnNonDate', function (): string {
            return 'string';
        });

        $this->assertSame('string', Date::returnNonDate());
    }
}
