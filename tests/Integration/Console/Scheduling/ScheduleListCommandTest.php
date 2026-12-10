<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use DateTimeZone;
use Illuminate\Console\Application;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Console\Scheduling\ScheduleListCommand;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ProcessUtils;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ScheduleListCommandTest extends TestCase
{
    public $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2023-01-01');
        ScheduleListCommand::resolveTerminalWidthUsing(fn () => 80);

        $this->schedule = $this->app->make(Schedule::class);
    }

    public function testDisplayEmptySchedule()
    {
        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutputToContain('No scheduled tasks have been defined.');
    }

    public function testDisplayEmptyScheduleAsJson()
    {
        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $output = Artisan::output();

        $this->assertJson($output);
        $this->assertJsonStringEqualsJsonString('[]', $output);
    }

    public function testDisplaySchedule()
    {
        $this->schedule->command(FooCommand::class)->quarterly();
        $this->schedule->command('inspire')->twiceDaily(14, 18);
        $this->schedule->command('foobar', ['a' => 'b'])->everyMinute();
        $this->schedule->job(FooJob::class)->everyMinute();
        $this->schedule->job(new FooParamJob('test'))->everyMinute();
        $this->schedule->job(FooJob::class)->name('foo-named-job')->everyMinute();
        $this->schedule->job(new FooParamJob('test'))->name('foo-named-param-job')->everyMinute();
        $this->schedule->command('inspire')->cron('0 9,17 * * *');
        $this->schedule->command('inspire')->cron("0 10\t* * *");
        $this->schedule->call(FooCall::class)->everyMinute();
        $this->schedule->call([FooCall::class, 'fooFunction'])->everyMinute();

        $this->schedule->call(fn () => '')->everyMinute();
        $closureLineNumber = __LINE__ - 1;
        $closureFilePath = __FILE__;

        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutput('  0 0     1 1-12/3 *  php artisan foo:command .... Next Due: 3 months from now')
            ->expectsOutput('  0 14,18 * *      *  php artisan inspire ........ Next Due: 14 hours from now')
            ->expectsOutput('  * *     * *      *  php artisan foobar a='.ProcessUtils::escapeArgument('b').' ... Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Illuminate\Tests\Integration\Console\Scheduling\FooJob  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Illuminate\Tests\Integration\Console\Scheduling\FooParamJob  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  foo-named-job .............. Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  foo-named-param-job ........ Next Due: 1 minute from now')
            ->expectsOutput('  0 9,17  * *      *  php artisan inspire ......... Next Due: 9 hours from now')
            ->expectsOutput('  0 10    * *      *  php artisan inspire ........ Next Due: 10 hours from now')
            ->expectsOutput('  * *     * *      *  Illuminate\Tests\Integration\Console\Scheduling\FooCall  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Closure at: Illuminate\Tests\Integration\Console\Scheduling\FooCall::fooFunction  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Closure at: '.$closureFilePath.':'.$closureLineNumber.'  Next Due: 1 minute from now');
    }

    public function testDisplayScheduleAsJson()
    {
        $this->schedule->command(FooCommand::class)->quarterly();
        $this->schedule->command('inspire')->twiceDaily(14, 18);
        $this->schedule->command('foobar', ['a' => 'b'])->everyMinute();
        $this->schedule->job(FooJob::class)->everyMinute();
        $this->schedule->job(new FooParamJob('test'))->everyMinute();
        $this->schedule->job(FooJob::class)->name('foo-named-job')->everyMinute();
        $this->schedule->job(new FooParamJob('test'))->name('foo-named-param-job')->everyMinute();
        $this->schedule->command('inspire')->cron('0 9,17 * * *');
        $this->schedule->call(fn () => '')->everyMinute();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(9, $data);

        $this->assertSame('0 0 1 1-12/3 *', $data[0]['expression']);
        $this->assertNull($data[0]['repeat_seconds']);
        $this->assertSame('php artisan foo:command', $data[0]['command']);
        $this->assertSame('This is the description of the command.', $data[0]['description']);
        $this->assertStringContainsString('2023-04-01 00:00:00', $data[0]['next_due_date']);
        $this->assertSame('3 months from now', $data[0]['next_due_date_human']);
        $this->assertFalse($data[0]['has_mutex']);
        $this->assertIsArray($data[0]['environments']);
        $this->assertEmpty($data[0]['environments']);
        $this->assertFalse($data[0]['on_one_server']);

        $this->assertSame('* * * * *', $data[2]['expression']);
        $this->assertSame('php artisan foobar a='.ProcessUtils::escapeArgument('b'), $data[2]['command']);
        $this->assertNull($data[2]['description']);
        $this->assertSame('1 minute from now', $data[2]['next_due_date_human']);

        $this->assertSame(FooJob::class, $data[3]['command']);

        $this->assertSame('foo-named-job', $data[5]['command']);

        $this->assertStringContainsString('Closure at:', $data[8]['command']);
        $this->assertStringContainsString('ScheduleListCommandTest.php', $data[8]['command']);
    }

    public function testDisplayScheduleAsJsonWithEnvironmentData()
    {
        $environment = 'production';
        $this->schedule->command(FooCommand::class)->quarterly()->environments($environment);

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);
        $this->assertIsArray($data);
        $this->assertCount(1, $data);

        $this->assertIsArray($data[0]['environments']);
        $this->assertNotEmpty($data[0]['environments']);
        $this->assertContains($environment, $data[0]['environments']);
    }

    public function testDisplayScheduleAsJsonWithOnOneServerData()
    {
        $this->schedule->command(FooCommand::class)->quarterly()->onOneServer();
        $this->schedule->command('inspire')->everyMinute();
        $this->schedule->call(fn () => '')->name('foo-callback')->everyMinute()->onOneServer();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(3, $data);

        $this->assertSame([true, false, true], array_column($data, 'on_one_server'));
    }

    public function testDisplayScheduleWithEnvironmentFilterAsJson()
    {
        $this->schedule->command(FooCommand::class)->environments('production')->everyMinute();
        $this->schedule->command('inspire')->environments('local')->everyTwoMinutes();
        $this->schedule->job(FooJob::class)->everyFiveMinutes();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--environment' => 'production',
            '--json' => true,
        ]);

        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(2, $data);

        $this->assertSame('* * * * *', $data[0]['expression']);
        $this->assertSame('php artisan foo:command', $data[0]['command']);
        $this->assertSame(['production'], $data[0]['environments']);

        $this->assertSame('*/5 * * * *', $data[1]['expression']);
        $this->assertSame(FooJob::class, $data[1]['command']);
        $this->assertSame([], $data[1]['environments']);
    }

    public function testDisplayScheduleWithMultipleEnvironmentFilterAsJson()
    {
        $this->schedule->command(FooCommand::class)->environments('production')->everyMinute();
        $this->schedule->command('foobar', ['a' => 'b'])->environments(['staging', 'local'])->everyTwoMinutes();
        $this->schedule->command('inspire')->environments('local')->everyFiveMinutes();
        $this->schedule->job(FooJob::class)->everyTenMinutes();

        $this->withoutMockingConsoleOutput()
            ->artisan('schedule:list --environment=staging --environment=local --json');

        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(3, $data);

        $this->assertSame('*/2 * * * *', $data[0]['expression']);
        $this->assertSame('php artisan foobar a='.ProcessUtils::escapeArgument('b'), $data[0]['command']);
        $this->assertSame(['staging', 'local'], $data[0]['environments']);

        $this->assertSame('*/5 * * * *', $data[1]['expression']);
        $this->assertSame('php artisan inspire', $data[1]['command']);
        $this->assertSame(['local'], $data[1]['environments']);

        $this->assertSame('*/10 * * * *', $data[2]['expression']);
        $this->assertSame(FooJob::class, $data[2]['command']);
        $this->assertSame([], $data[2]['environments']);
    }

    public function testDisplayScheduleWithSortAsJson()
    {
        $this->schedule->command(FooCommand::class)->quarterly();
        $this->schedule->command('inspire')->twiceDaily(14, 18);
        $this->schedule->command('foobar', ['a' => 'b'])->everyMinute();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--next' => true,
            '--json' => true,
        ]);
        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(3, $data);

        $this->assertSame('* * * * *', $data[0]['expression']);
        $this->assertSame('1 minute from now', $data[0]['next_due_date_human']);
        $this->assertSame('php artisan foobar a='.ProcessUtils::escapeArgument('b'), $data[0]['command']);

        $this->assertSame('0 14,18 * * *', $data[1]['expression']);
        $this->assertSame('14 hours from now', $data[1]['next_due_date_human']);
        $this->assertSame('php artisan inspire', $data[1]['command']);

        $this->assertSame('0 0 1 1-12/3 *', $data[2]['expression']);
        $this->assertSame('3 months from now', $data[2]['next_due_date_human']);
        $this->assertSame('php artisan foo:command', $data[2]['command']);
    }

    public function testDisplayScheduleAsJsonWithTimezone()
    {
        $this->schedule->command('inspire')->daily();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--timezone' => 'America/Chicago',
            '--json' => true,
        ]);
        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(1, $data);
        $this->assertSame('America/Chicago', $data[0]['timezone']);
        $this->assertStringContainsString('-06:00', $data[0]['next_due_date']);
        $this->assertSame('php artisan inspire', $data[0]['command']);
    }

    public function testDisplayScheduleAsJsonUsesTheEventsOwnExpressionAndTimezone()
    {
        $this->schedule->command('inspire')->cron('0 9 * * *')->timezone('Europe/Zurich');
        $this->schedule->command('inspire')->cron('0 9 * * *')->timezone(new DateTimeZone('America/New_York'));
        $this->schedule->command('inspire')->cron('0 9 * * *');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $data = json_decode(Artisan::output(), true);

        $this->assertCount(3, $data);

        $this->assertSame('0 9 * * *', $data[0]['expression']);
        $this->assertSame('Europe/Zurich', $data[0]['timezone']);
        $this->assertSame('2023-01-01 09:00:00 +01:00', $data[0]['next_due_date']);

        $this->assertSame('0 9 * * *', $data[1]['expression']);
        $this->assertSame('America/New_York', $data[1]['timezone']);
        $this->assertSame('2023-01-01 09:00:00 -05:00', $data[1]['next_due_date']);

        $this->assertSame('0 9 * * *', $data[2]['expression']);
        $this->assertSame('UTC', $data[2]['timezone']);
        $this->assertSame('2023-01-01 09:00:00 +00:00', $data[2]['next_due_date']);
    }

    #[DataProvider('daylightSavingTimeDatesProvider')]
    public function testDisplayScheduleAsJsonExpressionDoesNotChangeAcrossDaylightSavingTime($now)
    {
        Carbon::setTestNow($now);

        $this->schedule->command('inspire')->cron('5 0 1-28 * *')->timezone('Europe/Amsterdam');
        $this->schedule->command('inspire')->cron('0 9 * * *')->timezone('Europe/Zurich');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $data = json_decode(Artisan::output(), true);

        $this->assertSame(['5 0 1-28 * *', '0 9 * * *'], array_column($data, 'expression'));
        $this->assertSame(['Europe/Amsterdam', 'Europe/Zurich'], array_column($data, 'timezone'));
    }

    public static function daylightSavingTimeDatesProvider()
    {
        return [
            'summer time' => ['2026-09-30 12:00:00 UTC'],
            'winter time' => ['2026-10-28 12:00:00 UTC'],
        ];
    }

    public function testDisplayScheduleAsJsonUsesTheScheduleTimezone()
    {
        config(['app.schedule_timezone' => 'Europe/Zurich']);
        $this->app->forgetInstance(Schedule::class);

        $this->app->make(Schedule::class)->command('inspire')->cron('0 9 * * *');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $data = json_decode(Artisan::output(), true);

        $this->assertSame('0 9 * * *', $data[0]['expression']);
        $this->assertSame('Europe/Zurich', $data[0]['timezone']);
    }

    public function testDisplayScheduleAsJsonIgnoresTheAppTimezoneForEventsWithTheirOwnTimezone()
    {
        config(['app.timezone' => 'Europe/Zurich']);

        $this->schedule->command('inspire')->cron('0 9 * * *')->timezone('America/New_York');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $data = json_decode(Artisan::output(), true);

        $this->assertSame('0 9 * * *', $data[0]['expression']);
        $this->assertSame('America/New_York', $data[0]['timezone']);
    }

    public function testDisplayScheduleAsJsonDoesNotSplitEventsIntoMultipleRows()
    {
        $this->schedule->command('inspire')->cron('0 0 1 1-12/3 *')->timezone('Asia/Tokyo');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, ['--json' => true]);
        $data = json_decode(Artisan::output(), true);

        $this->assertCount(1, $data);
        $this->assertSame('0 0 1 1-12/3 *', $data[0]['expression']);
        $this->assertSame('Asia/Tokyo', $data[0]['timezone']);
    }

    public function testDisplayScheduleAsJsonConvertsEventsToTheTimezoneOption()
    {
        $this->schedule->command('inspire')->cron('0 9 * * *')->timezone('Europe/Zurich');
        $this->schedule->command('inspire')->daily();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--timezone' => 'UTC',
            '--json' => true,
        ]);
        $data = json_decode(Artisan::output(), true);

        $this->assertSame(['0 8 * * *', '0 0 * * *'], array_column($data, 'expression'));
        $this->assertSame(['UTC', 'UTC'], array_column($data, 'timezone'));
        $this->assertSame('2023-01-01 08:00:00 +00:00', $data[0]['next_due_date']);
    }

    public static function expressionTimezoneConversionProvider()
    {
        return [
            // [cron expression, event timezone, display timezone, expected expressions]

            // No conversion needed — same timezone
            'same timezone' => ['0 8 * * *', 'UTC', null, ['0 8 * * *']],

            // Wildcards — shift-invariant when the day fields are wildcards
            'every minute' => ['* * * * *', 'America/New_York', null, ['* * * * *']],
            'every five minutes' => ['*/5 * * * *', 'Asia/Tokyo', null, ['*/5 * * * *']],

            // Steps/ranges — expanded, shifted, and re-collapsed
            'every two hours' => ['0 */2 * * *', 'Asia/Tokyo', null, ['0 1-23/2 * * *']],
            'every odd hour' => ['0 1-23/2 * * *', 'Asia/Tokyo', null, ['0 */2 * * *']],
            'quarterly step month' => ['0 0 1 1-12/3 *', 'Asia/Tokyo', null, ['0 15 31 3,12 *', '0 15 30 6,9 *']],
            'weekdays range' => ['0 8 * * 1-5', 'Asia/Tokyo', null, ['0 23 * * 0-4']],

            // Simple hour shift (no day boundary)
            'daily LA to UTC' => ['0 8 * * *', 'America/Los_Angeles', null, ['0 16 * * *']],
            'daily Tokyo to UTC' => ['0 14 * * *', 'Asia/Tokyo', null, ['0 5 * * *']],
            '--timezone flag' => ['0 0 * * *', 'UTC', 'Asia/Tokyo', ['0 9 * * *']],

            // Hour wraparound (crosses midnight, no fixed day)
            'hour wraps forward' => ['0 23 * * *', 'Asia/Tokyo', null, ['0 14 * * *']],
            'hour wraps backward' => ['0 2 * * *', 'America/Los_Angeles', null, ['0 10 * * *']],

            // Half-hour timezone offset
            'Kolkata +5:30' => ['0 8 * * *', 'Asia/Kolkata', null, ['30 2 * * *']],
            'Kathmandu +5:45' => ['0 8 * * *', 'Asia/Kathmandu', null, ['15 2 * * *']],

            // Comma-separated hours — same carry direction
            'twice daily Tokyo' => ['0 9,17 * * *', 'Asia/Tokyo', null, ['0 0,8 * * *']],
            'twice daily Tokyo wrapping' => ['0 13,22 * * *', 'Asia/Tokyo', null, ['0 4,13 * * *']],

            // Comma-separated hours — mixed carries merge when the day fields are wildcards
            'twice daily LA mixed carry' => ['0 13,17 * * *', 'America/Los_Angeles', null, ['0 1,21 * * *']],
            'twice daily Tokyo mixed carry' => ['0 3,20 * * *', 'Asia/Tokyo', null, ['0 11,18 * * *']],

            // Day-of-week shifts
            'weekly Monday night LA' => ['0 22 * * 1', 'America/Los_Angeles', null, ['0 6 * * 2']],
            'weekly Wednesday morning Tokyo' => ['0 3 * * 3', 'Asia/Tokyo', null, ['0 18 * * 2']],
            'weekly Sunday night LA' => ['0 22 * * 0', 'America/Los_Angeles', null, ['0 6 * * 1']],
            'weekly Saturday morning Tokyo' => ['0 3 * * 6', 'Asia/Tokyo', null, ['0 18 * * 5']],

            // Day-of-month shifts
            'monthly 15th Tokyo (no day wrap)' => ['0 12 15 * *', 'Asia/Tokyo', null, ['0 3 15 * *']],
            'monthly 15th Tokyo (day wraps back)' => ['0 8 15 * *', 'Asia/Tokyo', null, ['0 23 14 * *']],
            // day 1 wraps into the previous month, whose last day varies (incl. February) — unchanged
            'monthly 1st Tokyo (day wraps back)' => ['0 1 1 * *', 'Asia/Tokyo', null, ['0 1 1 * *']],
            'monthly 1st LA (day wraps forward)' => ['0 22 1 * *', 'America/Los_Angeles', null, ['0 6 2 * *']],

            // Month shifts (day-of-month carry respects month lengths)
            'yearly Jan 1 Tokyo' => ['0 1 1 1 *', 'Asia/Tokyo', null, ['0 16 31 12 *']],
            'yearly Jul 1 Tokyo' => ['0 1 1 7 *', 'Asia/Tokyo', null, ['0 16 30 6 *']],
            'yearly Dec 31 LA' => ['0 22 31 12 *', 'America/Los_Angeles', null, ['0 6 1 1 *']],
            'dom 31 across months' => ['0 1 31 * *', 'Asia/Tokyo', null, ['0 16 30 1,3,5,7,8,10,12 *']],

            // Comma day-of-month
            'twice monthly Tokyo (no wrap)' => ['0 12 1,16 * *', 'Asia/Tokyo', null, ['0 3 1,16 * *']],
            // day 1 wraps into a month whose last day varies — unchanged
            'twice monthly Tokyo (wraps)' => ['0 1 1,16 * *', 'Asia/Tokyo', null, ['0 1 1,16 * *']],

            // Comma day-of-week
            'weekends LA night' => ['0 22 * * 0,6', 'America/Los_Angeles', null, ['0 6 * * 0,1']],

            // Hourly with minute offset (half-hour timezone)
            'hourly at 30 Kolkata' => ['30 * * * *', 'Asia/Kolkata', null, ['0 * * * *']],
            'hourly at 0 Kolkata' => ['0 * * * *', 'Asia/Kolkata', null, ['30 * * * *']],

            // Comma minutes with half-hour timezone — mixed minute carries (splits)
            // 15+(-30)=-15→45 (carry -1) and 45+(-30)=15 (no carry)
            'comma minutes Kolkata mixed carry' => ['15,45 8 * * *', 'Asia/Kolkata', null, ['45 2 * * *', '15 3 * * *']],

            // Hour ranges
            'hour range NY' => ['0 0-4 * * *', 'America/New_York', null, ['0 5-9 * * *']],
            'hour range with minute step Amsterdam' => ['*/10 8-23 * * *', 'Europe/Amsterdam', null, ['*/10 7-22 * * *']],
            'hour range with minute step Johannesburg' => ['*/10 8-23 * * *', 'Africa/Johannesburg', null, ['*/10 6-21 * * *']],
            'hour range LA' => ['0 8-11 * * *', 'America/Los_Angeles', null, ['0 16-19 * * *']],

            // Ranges/steps with half-hour timezone offsets
            'minute step Kolkata' => ['*/10 * * * *', 'Asia/Kolkata', null, ['*/10 * * * *']],
            'hour range Kolkata' => ['0 9-17 * * *', 'Asia/Kolkata', null, ['30 3-11 * * *']],
            'hour range Kathmandu' => ['0 9-11 * * *', 'Asia/Kathmandu', null, ['15 3-5 * * *']],

            // Day-of-week ranges shift with the day carry
            'weeknights range LA' => ['0 22 * * 1-5', 'America/Los_Angeles', null, ['0 6 * * 2-6']],
            'dow range wraps through Sunday' => ['0 3 * * 0-2', 'Asia/Tokyo', null, ['0 18 * * 0,1,6']],

            // Steps/wildcards split when a day field is fixed (no merge)
            'hour step with fixed day' => ['0 */2 15 * *', 'Asia/Tokyo', null, ['0 15-23/2 14 * *', '0 1-13/2 15 * *']],
            'wildcard hour with fixed day' => ['30 * 15 * *', 'Asia/Tokyo', null, ['30 15-23 14 * *', '30 0-14 15 * *']],
            'wildcard minute with half-hour offset' => ['* 8 * * *', 'Asia/Kolkata', null, ['30-59 2 * * *', '0-29 3 * * *']],

            // Unsupported syntax in a field that needs shifting — unchanged
            'named dow range needing shift' => ['0 8 * * MON-FRI', 'Asia/Tokyo', null, ['0 8 * * MON-FRI']],
            'last day of month needing shift' => ['0 8 L * *', 'Asia/Tokyo', null, ['0 8 L * *']],

            // Unsupported syntax in a field that does not need shifting — converts
            'named dow without day carry' => ['0 14 * * MON', 'Asia/Tokyo', null, ['0 5 * * MON']],

            // Wildcard dom with a restricted month splits at the month boundary
            'wildcard dom restricted month' => ['0 1 * 1 *', 'Asia/Tokyo', null, ['0 16 31 12 *', '0 16 1-30 1 *']],

            // Restricted dom and dow combine with "or" semantics — unchanged
            'dom and dow both restricted' => ['0 1 1 3 1', 'Asia/Tokyo', null, ['0 1 1 3 1']],
            'dow with restricted month' => ['0 1 * 1 1', 'Asia/Tokyo', null, ['0 1 * 1 1']],

            // February's length depends on the year — unchanged
            'into February' => ['0 1 1 3 *', 'Asia/Tokyo', null, ['0 1 1 3 *']],
            'out of February' => ['0 23 28 2 *', 'America/Los_Angeles', null, ['0 23 28 2 *']],
            'February 29th' => ['0 1 29 2 *', 'Asia/Tokyo', null, ['0 1 29 2 *']],
            'wildcard dom in February' => ['0 1 * 2 *', 'Asia/Tokyo', null, ['0 1 * 2 *']],

            // February shifts that do not depend on the year — convert
            'within February' => ['0 1 15 2 *', 'Asia/Tokyo', null, ['0 16 14 2 *']],
            'into February 1st' => ['0 22 31 1 *', 'America/Los_Angeles', null, ['0 6 1 2 *']],

            // The largest timezone difference can carry by two calendar days
            'two-day carry forward' => ['0 23 31 1 *', 'Etc/GMT+12', 'Pacific/Kiritimati', ['0 1 2 2 *']],
            'two-day carry backward' => ['0 0 1 4 *', 'Pacific/Kiritimati', 'Etc/GMT+12', ['0 22 30 3 *']],
        ];
    }

    #[DataProvider('expressionTimezoneConversionProvider')]
    public function testExpressionTimezoneConversion($expression, $eventTimezone, $displayTimezone, $expectedExpressions)
    {
        $this->schedule->command('inspire')->cron($expression)->timezone($eventTimezone);

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--timezone' => $displayTimezone ?? 'UTC',
            '--json' => true,
        ]);
        $output = Artisan::output();

        $data = json_decode($output, true);

        $this->assertCount(count($expectedExpressions), $data);

        foreach ($expectedExpressions as $index => $expected) {
            $this->assertSame($expected, $data[$index]['expression']);
        }
    }

    public function testExpressionTimezoneConversionUsesOffsetAtNextRunDate()
    {
        // Listed during BST (UTC+1), but both events next run after DST has
        // ended, so they convert with the UTC+0 offset in effect when they run.
        Carbon::setTestNow('2023-10-29');

        $this->schedule->command('inspire')->cron('0 0 30 10 *')->timezone('Europe/London');
        $this->schedule->command('inspire')->cron('0 0 30 6 *')->timezone('Europe/London');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--timezone' => 'UTC',
            '--json' => true,
        ]);

        $data = json_decode(Artisan::output(), true);

        $this->assertSame(['0 0 30 10 *', '0 23 29 6 *'], array_column($data, 'expression'));
    }

    public function testExpressionTimezoneConversionAcrossDstTransitionUsesOffsetAtNextRunDate()
    {
        Carbon::setTestNow('2024-10-26 22:30:00 UTC');

        $this->schedule->command('inspire')->cron('0 0,2 * * *')->timezone('Europe/London');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--timezone' => 'UTC',
            '--json' => true,
        ]);

        $data = json_decode(Artisan::output(), true);

        $this->assertSame(['0 1,23 * * *'], array_column($data, 'expression'));
    }

    public function testExpressionTimezoneConversionForMonthlyEventWhoseNextRunsStraddleDstTransition()
    {
        // The next run (October 1st) is in BST (UTC+1), the one after (November 1st) is in GMT (UTC+0).
        Carbon::setTestNow('2024-09-15');

        $this->schedule->command('inspire')->monthlyOn(1, '09:00')->timezone('Europe/London');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--timezone' => 'UTC',
            '--json' => true,
        ]);

        $data = json_decode(Artisan::output(), true);

        $this->assertSame(['0 8 1 * *'], array_column($data, 'expression'));
    }

    public function testDisplayScheduleCliSplitsExpressionWhenMixedCarry()
    {
        // 13+8=21 (no carry), 17+8=1 (carry +1) — the fixed day forces two CLI rows
        $this->schedule->command('inspire')->cron('0 13,17 1 * *')->timezone('America/Los_Angeles');

        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutputToContain('0 21 1 * *')
            ->expectsOutputToContain('0 1  2 * *');
    }

    public function testDisplayScheduleCliMergesMixedCarryWhenDaysAreWildcards()
    {
        // 13+8=21 (no carry), 17+8=1 (carry +1) — wildcard days merge into one CLI row
        $this->schedule->command('inspire')->twiceDaily(13, 17)->timezone('America/Los_Angeles');

        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutputToContain('0 1,21 * * *');
    }

    public function testDisplayScheduleCliConvertsExpression()
    {
        // 8:00 AM LA (UTC-8 in January) = 16:00 UTC
        $this->schedule->command('inspire')->dailyAt('08:00')->timezone('America/Los_Angeles');

        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutputToContain('0 16 * * *');
    }

    public function testDisplayScheduleAsJsonInVerboseMode()
    {
        $this->schedule->command(FooCommand::class)->quarterly();
        $this->schedule->command('inspire')->everyMinute();
        $this->schedule->call(fn () => '')->everyMinute();

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--json' => true,
            '-v' => true,
        ]);
        $output = Artisan::output();

        $this->assertJson($output);
        $data = json_decode($output, true);

        $this->assertIsArray($data);
        $this->assertCount(3, $data);

        $this->assertSame('0 0 1 1-12/3 *', $data[0]['expression']);
        $this->assertSame(Application::phpBinary().' '.Application::artisanBinary().' foo:command', $data[0]['command']);
        $this->assertSame('This is the description of the command.', $data[0]['description']);

        $this->assertSame('* * * * *', $data[1]['expression']);
        $this->assertSame(Application::phpBinary().' '.Application::artisanBinary().' inspire', $data[1]['command']);

        $this->assertStringContainsString('Closure at:', $data[2]['command']);
        $this->assertStringContainsString('ScheduleListCommandTest.php', $data[2]['command']);
    }

    public function testDisplayScheduleDueAtTheGivenTime()
    {
        $this->schedule->command('inspire')->everyMinute();
        $this->schedule->command('inspire')->hourly();
        $this->schedule->command('inspire')->dailyAt('03:00');
        $this->schedule->command('inspire')->daily();
        $this->schedule->command('inspire')->cron('0 9 * * *');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--at' => '2023-01-02 03:00',
            '--json' => true,
        ]);
        $data = json_decode(Artisan::output(), true);

        $this->assertSame(['* * * * *', '0 * * * *', '0 3 * * *'], array_column($data, 'expression'));
    }

    public function testDisplayScheduleDueAtTheGivenTimeUsesTheEventsTimezone()
    {
        $this->schedule->command('inspire')->cron('0 9 * * *')->timezone('Europe/Zurich');
        $this->schedule->command('inspire')->cron('0 9 * * *');

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--at' => '2023-01-02 08:00',
            '--json' => true,
        ]);
        $data = json_decode(Artisan::output(), true);

        $this->assertCount(1, $data);
        $this->assertSame('Europe/Zurich', $data[0]['timezone']);

        $this->withoutMockingConsoleOutput()->artisan(ScheduleListCommand::class, [
            '--at' => '2023-01-02 09:00',
            '--timezone' => 'Europe/Zurich',
            '--json' => true,
        ]);
        $data = json_decode(Artisan::output(), true);

        $this->assertCount(1, $data);
        $this->assertSame('Europe/Zurich', $data[0]['timezone']);
    }

    public function testDisplayScheduleDueAtTheGivenTimeWhenNoTasksAreDue()
    {
        $this->schedule->command('inspire')->daily();

        $this->artisan(ScheduleListCommand::class, ['--at' => '2023-01-02 03:00'])
            ->assertSuccessful()
            ->expectsOutputToContain('No scheduled tasks are due at [2023-01-02 03:00 +00:00].');
    }

    public function testDisplayScheduleWithSort()
    {
        $this->schedule->command(FooCommand::class)->quarterly();
        $this->schedule->command('inspire')->twiceDaily(14, 18);
        $this->schedule->command('foobar', ['a' => 'b'])->everyMinute();
        $this->schedule->job(FooJob::class)->everyMinute();
        $this->schedule->job(new FooParamJob('test'))->everyMinute();
        $this->schedule->job(FooJob::class)->name('foo-named-job')->everyMinute();
        $this->schedule->job(new FooParamJob('test'))->name('foo-named-param-job')->everyMinute();
        $this->schedule->command('inspire')->cron('0 9,17 * * *');
        $this->schedule->command('inspire')->cron("0 10\t* * *");
        $this->schedule->call(FooCall::class)->everyMinute();
        $this->schedule->call([FooCall::class, 'fooFunction'])->everyMinute();

        $this->schedule->call(fn () => '')->everyMinute();
        $closureLineNumber = __LINE__ - 1;
        $closureFilePath = __FILE__;

        $this->artisan(ScheduleListCommand::class, ['--next' => true])
            ->assertSuccessful()
            ->expectsOutput('  * *     * *      *  php artisan foobar a='.ProcessUtils::escapeArgument('b').' ... Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Illuminate\Tests\Integration\Console\Scheduling\FooJob  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Illuminate\Tests\Integration\Console\Scheduling\FooParamJob  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  foo-named-job .............. Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  foo-named-param-job ........ Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Illuminate\Tests\Integration\Console\Scheduling\FooCall  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Closure at: Illuminate\Tests\Integration\Console\Scheduling\FooCall::fooFunction  Next Due: 1 minute from now')
            ->expectsOutput('  * *     * *      *  Closure at: '.$closureFilePath.':'.$closureLineNumber.'  Next Due: 1 minute from now')
            ->expectsOutput('  0 9,17  * *      *  php artisan inspire ......... Next Due: 9 hours from now')
            ->expectsOutput('  0 10    * *      *  php artisan inspire ........ Next Due: 10 hours from now')
            ->expectsOutput('  0 14,18 * *      *  php artisan inspire ........ Next Due: 14 hours from now')
            ->expectsOutput('  0 0     1 1-12/3 *  php artisan foo:command .... Next Due: 3 months from now');
    }

    public function testDisplayScheduleInVerboseMode()
    {
        $this->schedule->command(FooCommand::class)->everyMinute();

        $this->artisan(ScheduleListCommand::class, ['-v' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Next Due: '.Carbon::now()->setMinutes(1)->format('Y-m-d H:i:s P'))
            ->expectsOutput('             ⇁ This is the description of the command.');
    }

    public function testDisplayScheduleSubMinute()
    {
        $this->schedule->command('inspire')->weekly()->everySecond();
        $this->schedule->command('inspire')->everyTwoSeconds();
        $this->schedule->command('inspire')->everyFiveSeconds();
        $this->schedule->command('inspire')->everyTenSeconds();
        $this->schedule->command('inspire')->everyFifteenSeconds();
        $this->schedule->command('inspire')->everyTwentySeconds();
        $this->schedule->command('inspire')->everyThirtySeconds();

        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutput('  * 0 * * 0 1s   php artisan inspire ............. Next Due: 1 second from now')
            ->expectsOutput('  * * * * * 2s   php artisan inspire ............ Next Due: 2 seconds from now')
            ->expectsOutput('  * * * * * 5s   php artisan inspire ............ Next Due: 5 seconds from now')
            ->expectsOutput('  * * * * * 10s  php artisan inspire ........... Next Due: 10 seconds from now')
            ->expectsOutput('  * * * * * 15s  php artisan inspire ........... Next Due: 15 seconds from now')
            ->expectsOutput('  * * * * * 20s  php artisan inspire ........... Next Due: 20 seconds from now')
            ->expectsOutput('  * * * * * 30s  php artisan inspire ........... Next Due: 30 seconds from now');
    }

    public function testClosureCommandsMayBeScheduled()
    {
        $closure = function () {
        };

        Artisan::command('one', $closure)->weekly()->everySecond();
        Artisan::command('two', $closure)->everyTwoSeconds();
        Artisan::command('three', $closure)->everyFiveSeconds();
        Artisan::command('four', $closure)->everyTenSeconds();
        Artisan::command('five', $closure)->everyFifteenSeconds();
        Artisan::command('six', $closure)->everyTwentySeconds()->hourly();
        Artisan::command('six', $closure)->everyThreeHours()->everySecond();

        $this->artisan(ScheduleListCommand::class)
            ->assertSuccessful()
            ->expectsOutput('  * 0   * * 0 1s   php artisan one ............... Next Due: 1 second from now')
            ->expectsOutput('  * *   * * * 2s   php artisan two .............. Next Due: 2 seconds from now')
            ->expectsOutput('  * *   * * * 5s   php artisan three ............ Next Due: 5 seconds from now')
            ->expectsOutput('  * *   * * * 10s  php artisan four ............ Next Due: 10 seconds from now')
            ->expectsOutput('  * *   * * * 15s  php artisan five ............ Next Due: 15 seconds from now')
            ->expectsOutput('  0 *   * * * 20s  php artisan six ............. Next Due: 20 seconds from now')
            ->expectsOutput('  * */3 * * * 1s   php artisan six ............... Next Due: 1 second from now');
    }

    protected function tearDown(): void
    {
        putenv('SHELL_VERBOSITY');

        parent::tearDown();
    }
}

class FooCommand extends Command
{
    protected $signature = 'foo:command';

    protected $description = 'This is the description of the command.';
}

class FooJob
{
}

class FooParamJob
{
    public function __construct($param)
    {
    }
}

class FooCall
{
    public function __invoke(): void
    {
    }

    public function fooFunction(): void
    {
    }
}
