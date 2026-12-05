<?php

namespace Illuminate\Tests\Console\Scheduling;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Container\Container;
use Illuminate\Support\ProcessUtils;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Illuminate\Tests\Console\Fixtures\FakeEventMutex;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

use function Illuminate\Support\php_binary;

class EventTest extends TestCase
{
    use VerifiesDoubles;

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testBuildCommandUsingUnix()
    {
        $event = new Event(new FakeEventMutex, 'php -i');

        $this->assertSame("php -i > '/dev/null' 2>&1", $event->buildCommand());
    }

    #[RequiresOperatingSystem('Windows')]
    public function testBuildCommandUsingWindows()
    {
        $event = new Event(new FakeEventMutex, 'php -i');

        $this->assertSame('php -i > "NUL" 2>&1', $event->buildCommand());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testBuildCommandInBackgroundUsingUnix()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->runInBackground();

        $scheduleId = '"framework'.DIRECTORY_SEPARATOR.'schedule-eeb46c93d45e928d62aaf684d727e213b7094822"';

        $this->assertSame("(php -i > '/dev/null' 2>&1 ; '".php_binary()."' 'artisan' schedule:finish {$scheduleId} \"$?\") > '/dev/null' 2>&1 &", $event->buildCommand());
    }

    #[RequiresOperatingSystem('Windows')]
    public function testBuildCommandInBackgroundUsingWindows()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->runInBackground();

        $scheduleId = '"framework'.DIRECTORY_SEPARATOR.'schedule-eeb46c93d45e928d62aaf684d727e213b7094822"';

        $this->assertSame('start /b cmd /v:on /c "(php -i & '.php_binary().' artisan schedule:finish '.$scheduleId.' ^!ERRORLEVEL^!) > "NUL" 2>&1"', $event->buildCommand());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testBuildCommandWithUserUsingUnix()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->user('forge');

        $this->assertSame("sudo -u forge -- sh -c 'php -i > '\''/dev/null'\'' 2>&1'", $event->buildCommand());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testBuildCommandWithUserAndSpacesInOutputPathUsingUnix()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->user('forge')->sendOutputTo('/my folder/foo.log');

        $this->assertSame("sudo -u forge -- sh -c 'php -i > '\''/my folder/foo.log'\'' 2>&1'", $event->buildCommand());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testBuildCommandWithUserAndSingleQuotesInOutputPathUsingUnix()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->user('forge')->sendOutputTo("/tmp/o'brien.log");

        $this->assertSame("sudo -u forge -- sh -c 'php -i > '\''/tmp/o'\''\'\'''\''brien.log'\'' 2>&1'", $event->buildCommand());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testBuildCommandInBackgroundWithUserUsingUnix()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->user('forge')->runInBackground();

        $scheduleId = '"framework'.DIRECTORY_SEPARATOR.'schedule-eeb46c93d45e928d62aaf684d727e213b7094822"';

        $background = "(php -i > '/dev/null' 2>&1 ; '".php_binary()."' 'artisan' schedule:finish {$scheduleId} \"$?\") > '/dev/null' 2>&1 &";

        $this->assertSame('sudo -u forge -- sh -c '.ProcessUtils::escapeArgument($background), $event->buildCommand());
    }

    public function testBuildCommandSendOutputTo()
    {
        $quote = (DIRECTORY_SEPARATOR === '\\') ? '"' : "'";

        $event = new Event(new FakeEventMutex, 'php -i');

        $event->sendOutputTo('/dev/null');
        $this->assertSame("php -i > {$quote}/dev/null{$quote} 2>&1", $event->buildCommand());

        $event = new Event(new FakeEventMutex, 'php -i');

        $event->sendOutputTo('/my folder/foo.log');
        $this->assertSame("php -i > {$quote}/my folder/foo.log{$quote} 2>&1", $event->buildCommand());
    }

    public function testBuildCommandAppendOutput()
    {
        $quote = (DIRECTORY_SEPARATOR === '\\') ? '"' : "'";

        $event = new Event(new FakeEventMutex, 'php -i');

        $event->appendOutputTo('/dev/null');
        $this->assertSame("php -i >> {$quote}/dev/null{$quote} 2>&1", $event->buildCommand());
    }

    public function testNextRunDate()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->dailyAt('10:15');

        $this->assertSame('10:15:00', $event->nextRunDate()->toTimeString());
    }

    public function testCustomMutexName()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->description('Fancy command description');

        $this->assertSame('framework'.DIRECTORY_SEPARATOR.'schedule-eeb46c93d45e928d62aaf684d727e213b7094822', $event->mutexName());

        $event->createMutexNameUsing(function (Event $event) {
            return Str::slug($event->description);
        });

        $this->assertSame('fancy-command-description', $event->mutexName());
    }

    public function testBeforeAndAfterCallbacksCanReceiveEvent()
    {
        $container = new Container;
        $beforeEvent = null;
        $afterEvent = null;
        $event = new Event(new FakeEventMutex, 'php -i');

        $event->before(function (Event $event) use (&$beforeEvent) {
            $beforeEvent = $event;
        });

        $event->after(function (Event $event) use (&$afterEvent) {
            $afterEvent = $event;
        });

        $event->callBeforeCallbacks($container);
        $event->callAfterCallbacks($container);

        $this->assertSame($event, $beforeEvent);
        $this->assertSame($event, $afterEvent);
    }

    public function testFilterCallbacksCanReceiveEvent()
    {
        $container = new Container;
        $filterEvent = null;
        $rejectEvent = null;
        $event = new Event(new FakeEventMutex, 'php -i');

        $event->when(function (Event $event) use (&$filterEvent) {
            $filterEvent = $event;

            return true;
        });

        $event->skip(function (Event $event) use (&$rejectEvent) {
            $rejectEvent = $event;

            return false;
        });

        $this->assertTrue($event->filtersPass($container));
        $this->assertSame($event, $filterEvent);
        $this->assertSame($event, $rejectEvent);
    }

    public function testEventCallbackResolvesByTypeRegardlessOfParameterName()
    {
        $container = new Container;
        $beforeEvent = null;
        $filterEvent = null;
        $event = new Event(new FakeEventMutex, 'php -i');

        $event->before(function (Event $scheduledEvent) use (&$beforeEvent) {
            $beforeEvent = $scheduledEvent;
        });

        $event->when(function (Event $scheduledEvent) use (&$filterEvent) {
            $filterEvent = $scheduledEvent;

            return true;
        });

        $event->callBeforeCallbacks($container);
        $this->assertTrue($event->filtersPass($container));

        $this->assertSame($event, $beforeEvent);
        $this->assertSame($event, $filterEvent);
    }

    public function testEventCallbackDoesNotInjectIntoUnrelatedTypedParameters()
    {
        $container = new Container;
        $stringValue = null;
        $event = new Event(new FakeEventMutex, 'php -i');

        $container->instance(Stringable::class, Str::of('injected-string'));

        $event->before(function (Stringable $value) use (&$stringValue) {
            $stringValue = (string) $value;
        });

        $event->callBeforeCallbacks($container);

        $this->assertSame('injected-string', $stringValue);
    }

    public function testFilterCallbacksMayBeInvokableObjects()
    {
        $container = new Container;
        $filter = new class
        {
            public int $calls = 0;

            public function __invoke(): bool
            {
                $this->calls++;

                return true;
            }
        };
        $reject = new class
        {
            public int $calls = 0;

            public function __invoke(): bool
            {
                $this->calls++;

                return false;
            }
        };
        $event = new Event(new FakeEventMutex, 'php -i');

        $event->when($filter);
        $event->skip($reject);

        $this->assertTrue($event->filtersPass($container));
        $this->assertSame(1, $filter->calls);
        $this->assertSame(1, $reject->calls);
    }

    public function testRunIndicatesWhenSkippedBecauseOverlapping()
    {
        $container = new Container;
        $beforeCallbackCalled = false;
        $event = new class(new FakeEventMutex, 'php -i') extends Event
        {
            public $executed = false;

            protected function execute($container)
            {
                $this->executed = true;

                return 0;
            }
        };

        $event->withoutOverlapping();
        $event->before(function () use (&$beforeCallbackCalled) {
            $beforeCallbackCalled = true;
        });

        $event->run($container);

        $this->assertTrue($event->skippedBecauseOverlapping);
        $this->assertFalse($event->executed);
        $this->assertFalse($beforeCallbackCalled);
    }

    public function testRunResetsSkippedBecauseOverlapping()
    {
        $container = new Container;
        $mutex = Double::for(EventMutex::class);
        $event = new class($mutex, 'php -i') extends Event
        {
            public $executions = 0;

            protected function execute($container)
            {
                $this->executions++;

                return 0;
            }
        };

        $event->withoutOverlapping();

        $mutex->expects('create')->times(2)->with($event)->returns(false, true);
        $mutex->expects('forget')->with($event);

        $event->run($container);
        $this->assertTrue($event->skippedBecauseOverlapping);

        $event->run($container);

        $this->assertFalse($event->skippedBecauseOverlapping);
        $this->assertSame(1, $event->executions);
    }

    public function testDaysOfMonthMethod()
    {
        $event = new Event(new FakeEventMutex, 'php -i');

        $event->daysOfMonth(1, 15);
        $this->assertSame('0 0 1,15 * *', $event->getExpression());

        $event = new Event(new FakeEventMutex, 'php -i');
        $event->daysOfMonth([1, 10, 20, 30]);
        $this->assertSame('0 0 1,10,20,30 * *', $event->getExpression());
    }

    public function testEventDoesNotRunWhenPausedByDefault()
    {
        $event = new Event(new FakeEventMutex, 'php -i');

        $this->assertFalse($event->runsWhenPaused());
    }

    public function testEventRunsWhenMarkedAsEvenWhenPaused()
    {
        $event = new Event(new FakeEventMutex, 'php -i');
        $event->evenWhenPaused();

        $this->assertTrue($event->runsWhenPaused());
    }

    public function testBuildForegroundCommandOnLaravelCloud()
    {
        $previousEnv = $_ENV['LARAVEL_CLOUD'] ?? null;
        $previousServer = $_SERVER['LARAVEL_CLOUD'] ?? null;
        $_ENV['LARAVEL_CLOUD'] = '1';
        $_SERVER['LARAVEL_CLOUD'] = '1';

        try {
            $default = new Event(new FakeEventMutex, 'php -i');
            $this->assertSame('(php -i) 2>&1', $default->buildCommand());

            $custom = (new Event(new FakeEventMutex, 'php -i'))->sendOutputTo('/tmp/cloud.log');
            $escaped = ProcessUtils::escapeArgument('/tmp/cloud.log');
            $this->assertSame(
                'exec 3>&1; status=$({ { (php -i) 4>&-; echo $? >&4; } 2>&1 | tee '.$escaped.' >&3; } 4>&1); exit ${status:-1}',
                $custom->buildCommand()
            );

            $appended = (new Event(new FakeEventMutex, 'php -i'))->appendOutputTo('/tmp/cloud.log');
            $this->assertSame(
                'exec 3>&1; status=$({ { (php -i) 4>&-; echo $? >&4; } 2>&1 | tee -a '.$escaped.' >&3; } 4>&1); exit ${status:-1}',
                $appended->buildCommand()
            );

            if (! windows_os()) {
                $withUser = (new Event(new FakeEventMutex, 'php -i'))->user('forge');
                $this->assertSame("sudo -u forge -- sh -c '(php -i) 2>&1'", $withUser->buildCommand());
            }
        } finally {
            if ($previousEnv === null) {
                unset($_ENV['LARAVEL_CLOUD']);
            } else {
                $_ENV['LARAVEL_CLOUD'] = $previousEnv;
            }
            if ($previousServer === null) {
                unset($_SERVER['LARAVEL_CLOUD']);
            } else {
                $_SERVER['LARAVEL_CLOUD'] = $previousServer;
            }
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testLaravelCloudForegroundCommandPreservesExitCodeAndOutput()
    {
        $previousEnv = $_ENV['LARAVEL_CLOUD'] ?? null;
        $previousServer = $_SERVER['LARAVEL_CLOUD'] ?? null;
        $_ENV['LARAVEL_CLOUD'] = '1';
        $_SERVER['LARAVEL_CLOUD'] = '1';

        $log = tempnam(sys_get_temp_dir(), 'laravel-cloud-');

        try {
            $rawExit = new Event(new FakeEventMutex, 'exit 7');
            $rawProcess = Process::fromShellCommandline($rawExit->buildCommand());
            $this->assertSame(7, $rawProcess->run());

            $failing = (new Event(
                new FakeEventMutex,
                ProcessUtils::escapeArgument(PHP_BINARY).' -r '.ProcessUtils::escapeArgument("fwrite(STDOUT, 'out:'); fwrite(STDERR, 'err'); exit(3);")
            ))->sendOutputTo($log);

            $streamed = '';
            $exitCode = Process::fromShellCommandline($failing->buildCommand())->run(function ($type, $buffer) use (&$streamed) {
                $streamed .= $buffer;
            });

            $this->assertSame(3, $exitCode);
            $this->assertSame('out:err', $streamed);
            $this->assertSame('out:err', file_get_contents($log));

            $appending = (new Event(
                new FakeEventMutex,
                ProcessUtils::escapeArgument(PHP_BINARY).' -r '.ProcessUtils::escapeArgument("echo ':more'; exit(0);")
            ))->appendOutputTo($log);

            $this->assertSame(0, Process::fromShellCommandline($appending->buildCommand())->run());
            $this->assertSame('out:err:more', file_get_contents($log));
        } finally {
            @unlink($log);
            if ($previousEnv === null) {
                unset($_ENV['LARAVEL_CLOUD']);
            } else {
                $_ENV['LARAVEL_CLOUD'] = $previousEnv;
            }
            if ($previousServer === null) {
                unset($_SERVER['LARAVEL_CLOUD']);
            } else {
                $_SERVER['LARAVEL_CLOUD'] = $previousServer;
            }
        }
    }
}
