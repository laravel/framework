<?php

namespace Illuminate\Tests\Process;

use Carbon\CarbonInterval;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Process\Exceptions\ProcessIdleTimedOutException;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Process\Factory;
use Illuminate\Process\PendingProcess;
use LogicException;
use OutOfBoundsException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Process\Process as SymfonyProcess;

class ProcessTest extends TestCase
{
    public function testSuccessfulProcess(): void
    {
        $factory = new Factory;
        $result = $factory->path(__DIR__)->run($this->ls());

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertFalse($result->failed());
        $this->assertEquals(0, $result->exitCode());
        $this->assertStringContainsString('ProcessTest.php', $result->output());
        $this->assertSame('', $result->errorOutput());

        $result->throw();
        $result->throwIf(true);
    }

    public function testProcessPool(): void
    {
        $factory = new Factory;

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->path(__DIR__)->command($this->ls()),
                $pool->path(__DIR__)->command($this->ls()),
            ];
        });

        $results = $pool->start()->wait();

        $this->assertTrue($results[0]->successful());
        $this->assertTrue($results[1]->successful());

        $this->assertStringContainsString('ProcessTest.php', $results[0]->output());
        $this->assertStringContainsString('ProcessTest.php', $results[1]->output());

        $this->assertTrue($results->successful());
    }

    public function testProcessPoolFailed(): void
    {
        $factory = new Factory;

        $factory->fake([
            'cat *' => $factory->result(exitCode: 1),
        ]);

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->path(__DIR__)->command($this->ls()),
                $pool->path(__DIR__)->command('cat test'),
            ];
        });

        $results = $pool->start()->wait();

        $this->assertTrue($results[0]->successful());
        $this->assertTrue($results[1]->failed());

        $this->assertTrue($results->failed());
    }

    public function testInvokedProcessPoolCount(): void
    {
        $factory = new Factory;

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->path(__DIR__)->command($this->ls()),
                $pool->path(__DIR__)->command($this->ls()),
            ];
        })->start();

        $this->assertCount(2, $pool);
    }

    public function testProcessPoolCanReceiveOutputForEachProcessViaStartMethod(): void
    {
        $factory = new Factory;

        $output = [];

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->path(__DIR__)->command($this->ls()),
                $pool->path(__DIR__)->command($this->ls()),
            ];
        })->start(function ($type, $buffer, $key) use (&$output): void {
            $output[$key][$type][] = $buffer;
        });

        $poolResults = $pool->wait();

        $this->assertNotSame([], $output[0]['out']);
        $this->assertNotSame([], $output[1]['out']);
        $this->assertInstanceOf(ProcessResult::class, $poolResults[0]);
        $this->assertInstanceOf(ProcessResult::class, $poolResults[1]);
        $this->assertStringContainsString('ProcessTest.php', $poolResults[0]->output());
        $this->assertStringContainsString('ProcessTest.php', $poolResults[1]->output());
    }

    public function testInvokedProcessPoolCanBeIterated(): void
    {
        $factory = new Factory;

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->as('first')->path(__DIR__)->command($this->ls()),
                $pool->as('second')->path(__DIR__)->command($this->ls()),
            ];
        })->start();

        $keys = [];

        foreach ($pool as $key => $process) {
            $keys[] = $key;
        }

        $pool->wait();

        $this->assertSame(['first', 'second'], $keys);
    }

    public function testProcessPoolResultsCanBeIterated(): void
    {
        $factory = new Factory;

        $results = $factory->pool(function ($pool): array {
            return [
                $pool->as('first')->path(__DIR__)->command($this->ls()),
                $pool->as('second')->path(__DIR__)->command($this->ls()),
            ];
        })->wait();

        $iterated = [];

        foreach ($results as $key => $result) {
            $iterated[$key] = $result->successful();
        }

        $this->assertSame(['first' => true, 'second' => true], $iterated);
    }

    public function testProcessPoolResultsCanBeEvaluatedByName(): void
    {
        $factory = new Factory;

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->as('first')->path(__DIR__)->command($this->ls()),
                $pool->as('second')->path(__DIR__)->command($this->ls()),
            ];
        })->wait();

        $this->assertTrue($pool['first']->successful());
        $this->assertTrue($pool['second']->successful());

        $this->assertStringContainsString('ProcessTest.php', $pool['first']->output());
        $this->assertStringContainsString('ProcessTest.php', $pool['second']->output());
    }

    public function testOutputCanBeRetrievedViaStartCallback(): void
    {
        $factory = new Factory;

        $output = [];

        $process = $factory->path(__DIR__)->start($this->ls(), function ($type, $buffer) use (&$output): void {
            $output[] = $buffer;
        });

        $process->wait();

        $this->assertStringContainsString('ProcessTest.php', implode('', $output));
    }

    public function testOutputCanBeRetrievedViaWaitCallback(): void
    {
        $factory = new Factory;

        $output = [];

        $process = $factory->path(__DIR__)->start($this->ls());

        $process->wait(function ($type, $buffer) use (&$output): void {
            $output[] = $buffer;
        });

        $this->assertStringContainsString('ProcessTest.php', implode('', $output));
    }

    public function testBasicProcessFake(): void
    {
        $factory = new Factory;
        $factory->fake();

        $result = $factory->run('ls -la');

        $this->assertSame('', $result->output());
        $this->assertSame('', $result->errorOutput());
        $this->assertEquals(0, $result->exitCode());
        $this->assertTrue($result->successful());
    }

    public function testBasicProcessFakeWithMultiLineCommand(): void
    {
        $factory = new Factory;

        $factory->preventStrayProcesses();

        $factory->fake([
            '*' => $expectedOutput = 'The output',
        ]);

        $result = $factory->run(<<<'COMMAND'
        git clone --depth 1 \
              --single-branch \
              --branch main \
              git://some-url .
        COMMAND);

        $this->assertSame(0, $result->exitCode());
        $this->assertSame("$expectedOutput\n", $result->output());
    }

    public function testProcessFakeWithMultiLineCommand(): void
    {
        $factory = new Factory;

        $factory->preventStrayProcesses();

        $factory->fake([
            '*--branch main*' => 'not this one',
            '*--branch develop*' => $expectedOutput = 'yes thank you',
        ]);

        $result = $factory->run(<<<'COMMAND'
        git clone --depth 1 \
              --single-branch \
              --branch develop \
              git://some-url .
        COMMAND);

        $this->assertSame(0, $result->exitCode());
        $this->assertSame("$expectedOutput\n", $result->output());
    }

    public function testProcessFakeExitCodes(): void
    {
        $factory = new Factory;
        $factory->fake(fn () => $factory->result('test output', exitCode: 1));

        $result = $factory->run('ls -la');
        $this->assertFalse($result->successful());
    }

    public function testProcessFakeExitCodeShorthand(): void
    {
        $factory = new Factory;
        $factory->fake(['ls -la' => 1]);

        $result = $factory->run('ls -la');
        $this->assertSame(1, $result->exitCode());
        $this->assertFalse($result->successful());
    }

    public function testProcessFakeExitCodeShorthandWhenStartingProcesses(): void
    {
        $factory = new Factory;
        $factory->fake(['ls -la' => 1]);

        $result = $factory->start('ls -la')->wait();
        $this->assertSame(1, $result->exitCode());
        $this->assertFalse($result->successful());
    }

    public function testBasicProcessFakeWithCustomOutput(): void
    {
        $factory = new Factory;
        $factory->fake(fn () => $factory->result('test output'));

        $result = $factory->run('ls -la');
        $this->assertSame("test output\n", $result->output());

        // Array of output...
        $factory = new Factory;
        $factory->fake(fn () => $factory->result(['line 1', 'line 2']));

        $result = $factory->run('ls -la');
        $this->assertSame("line 1\nline 2\n", $result->output());

        // Array of output with empty line...
        $factory = new Factory;
        $factory->fake(fn () => $factory->result(['line 1', '', 'line 2']));

        $result = $factory->run('ls -la');
        $this->assertSame("line 1\n\nline 2\n", $result->output());

        // Plain string...
        $factory = new Factory;
        $factory->fake(fn (): string => 'test output');

        $result = $factory->run('ls -la');
        $this->assertSame("test output\n", $result->output());

        // Plain array...
        $factory = new Factory;
        $factory->fake(fn (): array => ['line 1', 'line 2']);

        $result = $factory->run('ls -la');
        $this->assertSame("line 1\nline 2\n", $result->output());

        // Plain array with empty line...
        $factory = new Factory;
        $factory->fake(fn (): array => ['line 1', '', 'line 2']);

        $result = $factory->run('ls -la');
        $this->assertSame("line 1\n\nline 2\n", $result->output());

        // Process description...
        $factory = new Factory;
        $factory->fake(fn () => $factory->describe()->output('line 1')->output('line 2'));

        $result = $factory->run('ls -la');
        $this->assertSame("line 1\nline 2\n", $result->output());

        // Process description with empty line...
        $factory = new Factory;
        $factory->fake(fn () => $factory->describe()->output('line 1')->output('')->output('line 2'));

        $result = $factory->run('ls -la');
        $this->assertSame("line 1\n\nline 2\n", $result->output());
    }

    public function testProcessFakeWithErrorOutput(): void
    {
        $factory = new Factory;
        $factory->fake(fn () => $factory->result('standard output', 'error output'));

        $result = $factory->run('ls -la');
        $this->assertSame("standard output\n", $result->output());
        $this->assertSame("error output\n", $result->errorOutput());

        // Array of error output...
        $factory = new Factory;
        $factory->fake(fn () => $factory->result('standard output', ['line 1', 'line 2']));

        $result = $factory->run('ls -la');
        $this->assertSame("standard output\n", $result->output());
        $this->assertSame("line 1\nline 2\n", $result->errorOutput());

        // Using process description...
        $factory = new Factory;
        $factory->fake(fn () => $factory->describe()->output('standard output')->errorOutput('error output'));

        $result = $factory->run('ls -la');
        $this->assertSame("standard output\n", $result->output());
        $this->assertSame("error output\n", $result->errorOutput());
    }

    public function testCustomizedFakesPerCommand(): void
    {
        $factory = new Factory;

        $factory->fake([
            'ls *' => 'ls command',
            'cat *' => 'cat command',
        ]);

        $result = $factory->run('ls -la');
        $this->assertSame("ls command\n", $result->output());

        $result = $factory->run('cat composer.json');
        $this->assertSame("cat command\n", $result->output());
    }

    public function testProcessFakeSequences(): void
    {
        $factory = new Factory;

        $factory->fake([
            'ls *' => $factory->sequence()
                ->push('ls command 1')
                ->push('ls command 2'),
            'cat *' => 'cat command',
        ]);

        $result = $factory->run('ls -la');
        $this->assertSame("ls command 1\n", $result->output());

        $result = $factory->run('ls -la');
        $this->assertSame("ls command 2\n", $result->output());

        $result = $factory->run('cat composer.json');
        $this->assertSame("cat command\n", $result->output());
    }

    public function testProcessFakeSequencesCanReturnEmptyResultsWhenSequenceIsEmpty(): void
    {
        $factory = new Factory;

        $factory->fake([
            'ls *' => $factory->sequence()
                ->push('ls command 1')
                ->push('ls command 2')
                ->dontFailWhenEmpty(),
        ]);

        $result = $factory->run('ls -la');
        $this->assertSame("ls command 1\n", $result->output());

        $result = $factory->run('ls -la');
        $this->assertSame("ls command 2\n", $result->output());

        $result = $factory->run('ls -la');
        $this->assertSame('', $result->output());
    }

    public function testProcessFakeSequencesCanThrowWhenSequenceIsEmpty(): void
    {
        $this->expectException(OutOfBoundsException::class);

        $factory = new Factory;

        $factory->fake([
            'ls *' => $factory->sequence()
                ->push('ls command 1')
                ->push('ls command 2'),
        ]);

        $result = $factory->run('ls -la');
        $this->assertSame("ls command 1\n", $result->output());

        $result = $factory->run('ls -la');
        $this->assertSame("ls command 2\n", $result->output());

        $result = $factory->run('ls -la');
    }

    public function testStrayProcessesCanBePreventedWithStringCommand(): void
    {
        $this->expectExceptionObject(new RuntimeException('Attempted process ['));
        $this->expectExceptionMessage('cat composer.json');
        $this->expectExceptionMessage('] without a matching fake.');

        $factory = new Factory;

        $factory->preventStrayProcesses();

        $factory->fake([
            'ls *' => 'ls command',
        ]);

        $result = $factory->run('cat composer.json');
    }

    public function testStrayProcessesCanBePreventedWithArrayCommand(): void
    {
        $this->expectExceptionObject(new RuntimeException('Attempted process ['));
        $this->expectExceptionMessage('cat composer.json');
        $this->expectExceptionMessage('] without a matching fake.');

        $factory = new Factory;

        $factory->preventStrayProcesses();

        $factory->fake([
            'ls *' => 'ls command',
        ]);

        $result = $factory->run(['cat composer.json']);
    }

    public function testStrayProcessesActuallyRunByDefault(): void
    {
        $factory = new Factory;

        $factory->fake([
            'cat *' => 'cat command',
        ]);

        $result = $factory->path(__DIR__)->run($this->ls());
        $this->assertStringContainsString('ProcessTest.php', $result->output());
    }

    public function testProcessFakeThrowShorthand(): void
    {
        $this->expectExceptionObject(new RuntimeException('fake exception message'));

        $factory = new Factory;

        $factory->fake(['cat me' => new RuntimeException('fake exception message')]);

        $factory->run('cat me');
    }

    public function testProcessFakeThrowShorthandWhenStartingProcesses(): void
    {
        $this->expectExceptionObject(new RuntimeException('fake exception message'));

        $factory = new Factory;

        $factory->fake(['cat me' => new RuntimeException('fake exception message')]);

        $factory->start('cat me');
    }

    public function testFakeProcessesCanThrow(): void
    {
        $this->expectException(ProcessFailedException::class);

        $factory = new Factory;

        $factory->fake(fn () => $factory->result(exitCode: 1));

        $result = $factory->path(__DIR__)->run($this->ls());
        $result->throw();
    }

    public function testFakeProcessesThrowIfTrue(): void
    {
        $this->expectException(ProcessFailedException::class);

        $factory = new Factory;

        $factory->fake(fn () => $factory->result(exitCode: 1));

        $result = $factory->path(__DIR__)->run($this->ls());
        $result->throwIf(true);
    }

    public function testFakeProcessesDontThrowIfFalse(): void
    {
        $factory = new Factory;

        $factory->fake(fn () => $factory->result(exitCode: 1));

        $result = $factory->path(__DIR__)->run($this->ls());
        $result->throwIf(false);

        $this->assertTrue(true);
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanHaveErrorOutput(): void
    {
        $factory = new Factory;
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&2; exit 1;');

        $this->assertFalse($result->successful());
        $this->assertSame('', $result->output());
        $this->assertSame("Hello World\n", $result->errorOutput());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testQuietProcessesReturnEmptyOutput(): void
    {
        $factory = new Factory;
        $result = $factory->quietly()->path(__DIR__)->run('echo "Hello World"; echo "Hello World" >&2; exit 1;');

        $this->assertFalse($result->successful());
        $this->assertSame(1, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame('', $result->errorOutput());
        $this->assertFalse($result->seeInOutput('Hello World'));
        $this->assertFalse($result->seeInErrorOutput('Hello World'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testQuietProcessesCanThrow(): void
    {
        $factory = new Factory;
        $result = $factory->quietly()->path(__DIR__)->run('echo "Hello World" >&2; exit 1;');

        try {
            $result->throw();

            $this->fail('A ProcessFailedException was not thrown.');
        } catch (ProcessFailedException $e) {
            $this->assertSame(<<<'EOT'
                The command "echo "Hello World" >&2; exit 1;" failed.

                Exit Code: 1
                EOT, $e->getMessage()
            );

            $this->assertSame(1, $e->getCode());
            $this->assertSame($result, $e->result);
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testQuietProcessesInPoolsCanThrow(): void
    {
        $this->expectException(ProcessFailedException::class);

        $factory = new Factory;

        $results = $factory->concurrently(fn ($pool): array => [
            $pool->quietly()->path(__DIR__)->command('exit 1;'),
        ]);

        $this->assertTrue($results->failed());

        $results[0]->throw();
    }

    public function testFakeProcessesCanThrowWithoutOutput(): void
    {
        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage(<<<'EOT'
            The command "exit 1;" failed.

            Exit Code: 1
            EOT
        );

        $factory = new Factory;
        $factory->fake(fn () => $factory->result(exitCode: 1));
        $result = $factory->path(__DIR__)->run('exit 1;');

        $result->throw();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanThrowWithoutOutput(): void
    {
        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage(<<<'EOT'
            The command "exit 1;" failed.

            Exit Code: 1
            EOT
        );

        $factory = new Factory;
        $result = $factory->path(__DIR__)->run('exit 1;');

        $result->throw();
    }

    public function testFakeProcessesCanThrowWithErrorOutput(): void
    {
        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage(<<<'EOT'
            The command "echo "Hello World" >&2; exit 1;" failed.

            Exit Code: 1

            Error Output:
            ================
            Hello World
            EOT
        );

        $factory = new Factory;
        $factory->fake(fn () => $factory->result(errorOutput: 'Hello World', exitCode: 1));
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&2; exit 1;');

        $result->throw();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanThrowWithErrorOutput(): void
    {
        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage(<<<'EOT'
            The command "echo "Hello World" >&2; exit 1;" failed.

            Exit Code: 1

            Error Output:
            ================
            Hello World
            EOT
        );

        $factory = new Factory;
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&2; exit 1;');

        $result->throw();
    }

    public function testFakeProcessesCanThrowWithOutput(): void
    {
        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage(<<<'EOT'
            The command "echo "Hello World" >&1; exit 1;" failed.

            Exit Code: 1

            Output:
            ================
            Hello World
            EOT
        );

        $factory = new Factory;
        $factory->fake(fn () => $factory->result(output: 'Hello World', exitCode: 1));
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&1; exit 1;');

        $result->throw();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanThrowWithOutput(): void
    {
        $this->expectException(ProcessFailedException::class);
        $this->expectExceptionMessage(<<<'EOT'
            The command "echo "Hello World" >&1; exit 1;" failed.

            Exit Code: 1

            Output:
            ================
            Hello World
            EOT
        );

        $factory = new Factory;
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&1; exit 1;');

        $result->throw();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanTimeout(): void
    {
        $this->expectException(ProcessTimedOutException::class);
        $this->expectExceptionMessage(
            'The process "sleep 2; exit 1;" exceeded the timeout of 1 seconds.'
        );

        $factory = new Factory;
        $result = $factory->timeout(1)->path(__DIR__)->run('sleep 2; exit 1;');

        $result->throw();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testATimeoutCanBeSetWithACarbonInterval(): void
    {
        $this->expectException(ProcessTimedOutException::class);
        $this->expectExceptionMessage(
            'The process "sleep 2; exit 1;" exceeded the timeout of 1 seconds.'
        );

        $factory = new Factory;
        $timeout = CarbonInterval::milliseconds(1_000);
        $result = $factory->timeout($timeout)->path(__DIR__)->run('sleep 2; exit 1;');

        $result->throw();
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testASubSecondTimeoutCanBeSetWithACarbonInterval(): void
    {
        $factory = new Factory;

        try {
            $factory->timeout(CarbonInterval::milliseconds(500))->path(__DIR__)->run('sleep 2;');

            $this->fail('The process did not time out.');
        } catch (ProcessTimedOutException $e) {
            $this->assertSame(0.5, $e->exceededTimeout());
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testASubSecondIdleTimeoutCanBeSetWithACarbonInterval(): void
    {
        $factory = new Factory;

        try {
            $factory->idleTimeout(CarbonInterval::milliseconds(500))->path(__DIR__)->run('sleep 2;');

            $this->fail('The process did not time out.');
        } catch (ProcessIdleTimedOutException $e) {
            $this->assertSame(0.5, $e->exceededTimeout());
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testGeneralTimeoutsThrowTheBaseException(): void
    {
        $factory = new Factory;

        try {
            $factory->timeout(1)->path(__DIR__)->run('sleep 2;');

            $this->fail('The process did not time out.');
        } catch (ProcessTimedOutException $e) {
            $this->assertNotInstanceOf(ProcessIdleTimedOutException::class, $e);
            $this->assertSame(1.0, $e->exceededTimeout());
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testIdleTimeoutsThrowTheIdleException(): void
    {
        $factory = new Factory;

        try {
            $factory->timeout(10)->idleTimeout(1)->path(__DIR__)->run('sleep 5;');

            $this->fail('The process did not time out.');
        } catch (ProcessIdleTimedOutException $e) {
            $this->assertSame(1.0, $e->exceededTimeout());
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testIdleTimeoutsAreStillCaughtByTheBaseException(): void
    {
        $this->expectException(ProcessTimedOutException::class);

        $factory = new Factory;
        $factory->timeout(10)->idleTimeout(1)->path(__DIR__)->run('sleep 5;');
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testTimedOutProcessesStillExposeTheirResult(): void
    {
        $factory = new Factory;

        try {
            $factory->timeout(1)->path(__DIR__)->run('echo "Hello World"; sleep 2;');

            $this->fail('The process did not time out.');
        } catch (ProcessTimedOutException $e) {
            $this->assertStringContainsString('Hello World', $e->result->output());
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanThrowIfTrue(): void
    {
        $this->expectException(ProcessFailedException::class);

        $factory = new Factory;
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&2; exit 1;');

        $result->throwIf(true);
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesDoesntThrowIfFalse(): void
    {
        $factory = new Factory;
        $result = $factory->path(__DIR__)->run('echo "Hello World" >&2; exit 1;');

        $result->throwIf(false);

        $this->assertTrue(true);
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanUseStandardInput(): void
    {
        $factory = new Factory();
        $result = $factory->input('foobar')->run('cat');

        $this->assertSame('foobar', $result->output());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testRealProcessesCanInheritStandardStreams(): void
    {
        if (! method_exists(SymfonyProcess::class, 'inheritStdio')) {
            $this->markTestSkipped('Requires symfony/process 8.2 or later.');
        }

        $factory = new Factory;
        $result = $factory->inheritStdio()->run('exit 3');

        $this->assertSame(3, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    public function testRealProcessesCannotInheritStandardStreamsBeforeSymfony82(): void
    {
        if (method_exists(SymfonyProcess::class, 'inheritStdio')) {
            $this->markTestSkipped('Requires symfony/process older than 8.2.');
        }

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Inheriting the standard streams requires symfony/process 8.2 or later.');

        (new Factory)->inheritStdio()->run('ls');
    }

    public function testProcessesInheritingStandardStreamsCanBeFaked(): void
    {
        $factory = new Factory;
        $factory->fake(['ls *' => 'ls command']);

        $result = $factory->inheritStdio()->run('ls -la');

        $this->assertSame("ls command\n", $result->output());
        $factory->assertRan(fn (PendingProcess $process) => $process->inheritStdio);
    }

    public function testAsynchronousProcessesInheritingStandardStreamsCanBeFaked(): void
    {
        $factory = new Factory;
        $factory->fake(['ls *' => 'ls command']);

        $result = $factory->inheritStdio()->start('ls -la')->wait();

        $this->assertSame("ls command\n", $result->output());
        $factory->assertRan(fn (PendingProcess $process) => $process->inheritStdio);
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testProcessPipe(): void
    {
        $factory = new Factory;
        $factory->fake([
            'cat *' => "Hello, world\nfoo\nbar",
        ]);

        $pipe = $factory->pipe(function ($pipe): void {
            $pipe->command('cat test');
            $pipe->command('grep -i "foo"');
        });

        $this->assertSame("foo\n", $pipe->output());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testProcessPipeFailed(): void
    {
        $factory = new Factory;
        $factory->fake([
            'cat *' => $factory->result(exitCode: 1),
        ]);

        $pipe = $factory->pipe(function ($pipe): void {
            $pipe->command('cat test');
            $pipe->command('grep -i "foo"');
        });

        $this->assertTrue($pipe->failed());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testProcessSimplePipe(): void
    {
        $factory = new Factory;
        $factory->fake([
            'cat *' => "Hello, world\nfoo\nbar",
        ]);

        $pipe = $factory->pipe([
            'cat test',
            'grep -i "foo"',
        ]);

        $this->assertSame("foo\n", $pipe->output());
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testProcessSimplePipeFailed(): void
    {
        $factory = new Factory;
        $factory->fake([
            'cat *' => $factory->result(exitCode: 1),
        ]);

        $pipe = $factory->pipe([
            'cat test',
            'grep -i "foo"',
        ]);

        $this->assertTrue($pipe->failed());
    }

    public function testFakeInvokedProcessOutputWithLatestOutput(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('ONE')
                ->output('TWO')
                ->output('THREE')
                ->runsFor(iterations: 3);
        });

        $process = $factory->start('echo "ONE"; sleep 1; echo "TWO"; sleep 1; echo "THREE"; sleep 1;');

        $latestOutput = [];
        $output = [];

        while ($process->running()) {
            $latestOutput[] = $process->latestOutput();
            $output[] = $process->output();
        }

        $this->assertSame("ONE\n", $latestOutput[0]);
        $this->assertSame("ONE\nTWO\n", $output[0]);

        $this->assertSame("THREE\n", $latestOutput[1]);
        $this->assertSame("ONE\nTWO\nTHREE\n", $output[1]);

        $this->assertSame('', $latestOutput[2]);
        $this->assertSame("ONE\nTWO\nTHREE\n", $output[2]);
    }

    public function testFakeInvokedProcessWaitUntil(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('WAITING')
                ->output('READY')
                ->output('DONE')
                ->runsFor(iterations: 3);
        });

        $process = $factory->start('echo "WAITING"; sleep 1; echo "READY"; sleep 1; echo "DONE";');

        $callbackInvoked = [];

        $result = $process->waitUntil(function ($type, $buffer) use (&$callbackInvoked): bool {
            $callbackInvoked[] = $buffer;

            return str_contains($buffer, 'READY');
        });

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertContains("WAITING\n", $callbackInvoked);
        $this->assertContains("READY\n", $callbackInvoked);
    }

    public function testFakeInvokedProcessWaitUntilWithNoCallback(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('OUTPUT');
        });

        $process = $factory->start('echo "OUTPUT"');

        $result = $process->waitUntil();

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertSame("OUTPUT\n", $result->output());
    }

    public function testFakeInvokedProcessWaitUntilWithErrorOutput(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('STDOUT')
                ->errorOutput('ERROR1')
                ->errorOutput('TARGET_ERROR')
                ->output('MORE_STDOUT')
                ->runsFor(iterations: 4);
        });

        $process = $factory->start('echo "STDOUT"; echo "ERROR1" >&2; echo "TARGET_ERROR" >&2; echo "MORE_STDOUT";');

        $callbackInvoked = [];

        $result = $process->waitUntil(function ($type, $buffer) use (&$callbackInvoked): bool {
            $callbackInvoked[] = [$type, $buffer];

            return str_contains($buffer, 'TARGET_ERROR');
        });

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertContains(['out', "STDOUT\n"], $callbackInvoked);
        $this->assertContains(['err', "ERROR1\n"], $callbackInvoked);
        $this->assertContains(['err', "TARGET_ERROR\n"], $callbackInvoked);
    }

    public function testFakeInvokedProcessWaitUntilCalledTwice(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('FIRST')
                ->output('SECOND')
                ->output('THIRD')
                ->output('FOURTH')
                ->runsFor(iterations: 4);
        });

        $process = $factory->start('echo "FIRST"; echo "SECOND"; echo "THIRD"; echo "FOURTH";');

        $firstCallbackInvoked = [];
        $secondCallbackInvoked = [];

        $firstResult = $process->waitUntil(function ($type, $buffer) use (&$firstCallbackInvoked): bool {
            $firstCallbackInvoked[] = $buffer;

            return str_contains($buffer, 'SECOND');
        });

        $this->assertInstanceOf(ProcessResult::class, $firstResult);
        $this->assertTrue($firstResult->successful());
        $this->assertContains("FIRST\n", $firstCallbackInvoked);
        $this->assertContains("SECOND\n", $firstCallbackInvoked);
        $this->assertCount(2, $firstCallbackInvoked);

        $secondResult = $process->waitUntil(function ($type, $buffer) use (&$secondCallbackInvoked): bool {
            $secondCallbackInvoked[] = $buffer;

            return str_contains($buffer, 'FOURTH');
        });

        $this->assertInstanceOf(ProcessResult::class, $secondResult);
        $this->assertTrue($secondResult->successful());
        $this->assertContains("THIRD\n", $secondCallbackInvoked);
        $this->assertContains("FOURTH\n", $secondCallbackInvoked);
        $this->assertCount(2, $secondCallbackInvoked);
    }

    public function testFakeInvokedProcessWaitUntilThatNeverMatches(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('LINE1')
                ->output('LINE2')
                ->output('LINE3')
                ->runsFor(iterations: 3);
        });

        $process = $factory->start('echo "LINE1"; echo "LINE2"; echo "LINE3";');

        $callbackInvoked = [];

        $result = $process->waitUntil(function ($type, $buffer) use (&$callbackInvoked): bool {
            $callbackInvoked[] = $buffer;

            return str_contains($buffer, 'NEVER_MATCHES');
        });

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertCount(3, $callbackInvoked);
        $this->assertContains("LINE1\n", $callbackInvoked);
        $this->assertContains("LINE2\n", $callbackInvoked);
        $this->assertContains("LINE3\n", $callbackInvoked);
    }

    public function testFakeInvokedProcessWaitUntilFollowedByWait(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('FIRST')
                ->output('SECOND')
                ->output('THIRD')
                ->runsFor(iterations: 3);
        });

        $process = $factory->start('echo "FIRST"; echo "SECOND"; echo "THIRD";');

        $waitUntilCallbacks = [];
        $waitCallbacks = [];

        $process->waitUntil(function ($type, $buffer) use (&$waitUntilCallbacks): bool {
            $waitUntilCallbacks[] = $buffer;

            return str_contains($buffer, 'FIRST');
        });

        $result = $process->wait(function ($type, $buffer) use (&$waitCallbacks): void {
            $waitCallbacks[] = $buffer;
        });

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertCount(1, $waitUntilCallbacks);
        $this->assertSame("FIRST\n", $waitUntilCallbacks[0]);
        $this->assertCount(2, $waitCallbacks);
        $this->assertContains("SECOND\n", $waitCallbacks);
        $this->assertContains("THIRD\n", $waitCallbacks);
    }

    public function testFakeInvokedProcessWaitCalledTwice(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('FIRST')
                ->output('SECOND')
                ->output('THIRD')
                ->runsFor(iterations: 3);
        });

        $process = $factory->start('echo "FIRST"; echo "SECOND"; echo "THIRD";');

        $firstCallbackInvoked = [];
        $secondCallbackInvoked = [];

        $firstResult = $process->wait(function ($type, $buffer) use (&$firstCallbackInvoked): void {
            $firstCallbackInvoked[] = $buffer;
        });

        $this->assertInstanceOf(ProcessResult::class, $firstResult);
        $this->assertTrue($firstResult->successful());
        $this->assertCount(3, $firstCallbackInvoked);
        $this->assertContains("FIRST\n", $firstCallbackInvoked);
        $this->assertContains("SECOND\n", $firstCallbackInvoked);
        $this->assertContains("THIRD\n", $firstCallbackInvoked);

        $secondResult = $process->wait(function ($type, $buffer) use (&$secondCallbackInvoked): void {
            $secondCallbackInvoked[] = $buffer;
        });

        $this->assertInstanceOf(ProcessResult::class, $secondResult);
        $this->assertTrue($secondResult->successful());
        $this->assertEmpty($secondCallbackInvoked);
    }

    public function testFakeInvokedProcessWaitFollowedByWaitUntil(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('FIRST')
                ->output('SECOND')
                ->output('THIRD')
                ->runsFor(iterations: 3);
        });

        $process = $factory->start('echo "FIRST"; echo "SECOND"; echo "THIRD";');

        $waitCallbacks = [];
        $waitUntilCallbacks = [];

        $process->wait(function ($type, $buffer) use (&$waitCallbacks): void {
            $waitCallbacks[] = $buffer;
        });

        $result = $process->waitUntil(function ($type, $buffer) use (&$waitUntilCallbacks): bool {
            $waitUntilCallbacks[] = $buffer;

            return str_contains($buffer, 'THIRD');
        });

        $this->assertInstanceOf(ProcessResult::class, $result);
        $this->assertTrue($result->successful());
        $this->assertCount(3, $waitCallbacks);
        $this->assertEmpty($waitUntilCallbacks);
    }

    public function testFakeInvokedProcessCanBeStopped(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('STARTED')
                ->exitCode(143)
                ->runsFor(iterations: 10);
        });

        $process = $factory->start('sleep 100');

        $this->assertTrue($process->running());
        $this->assertSame(143, $process->stop());
        $this->assertFalse($process->running());
    }

    public function testFakeInvokedProcessStopsInvokingOutputHandlerOnceStopped(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('FIRST')
                ->output('SECOND')
                ->output('THIRD')
                ->runsFor(iterations: 10);
        });

        $output = [];

        $process = $factory->start('sleep 100', function ($type, $buffer) use (&$output): void {
            $output[] = $buffer;
        });

        while ($process->running()) {
            $process->stop();
        }

        $this->assertSame(["FIRST\n"], $output);
    }

    public function testFakeInvokedProcessStopsInvokingOutputHandlerWhenStoppedFromWithinIt(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()
                ->output('FIRST')
                ->output('SECOND')
                ->output('THIRD')
                ->runsFor(iterations: 10);
        });

        $output = [];

        $process = $factory->start('sleep 100');

        $process->waitUntil(function ($type, $buffer) use (&$output, &$process): bool {
            $output[] = $buffer;

            $process->stop();

            return false;
        });

        $this->assertSame(["FIRST\n"], $output);
    }

    public function testFakeInvokedProcessPoolCanBeStopped(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()->runsFor(iterations: 10);
        });

        $pool = $factory->pool(function ($pool): array {
            return [
                $pool->command('sleep 100'),
                $pool->command('sleep 100'),
            ];
        })->start();

        $this->assertCount(2, $pool->running());

        $pool->stop();

        $this->assertCount(0, $pool->running());
    }

    public function testFakeInvokedProcessNeverTimesOut(): void
    {
        $factory = new Factory;

        $factory->fake(function () use ($factory) {
            return $factory->describe()->runsFor(iterations: 10);
        });

        $process = $factory->timeout(1)->start('sleep 100');

        $this->assertNull($process->ensureNotTimedOut());
    }

    public function testBasicFakeAssertions(): void
    {
        $factory = new Factory;

        $factory->fake();

        $result = $factory->run('ls -la');

        $factory->assertRan(function ($process, $result): bool {
            return $process->command === 'ls -la';
        });

        $factory->assertRanTimes(function ($process, $result): bool {
            return $process->command === 'ls -la';
        }, 1);

        $factory->assertNotRan(function ($process, $result): bool {
            return $process->command === 'cat foo';
        });
    }

    public function testAssertRanWithFalsyCommandString(): void
    {
        $factory = new Factory;

        $factory->fake();

        $factory->run('0');

        $factory->assertRan('0');
        $factory->assertRanTimes('0', 1);
        $factory->assertNotRan('ls -la');
    }

    public function testAssertRanWithFalsyStartedCommandString(): void
    {
        $factory = new Factory;

        $factory->fake();

        $factory->start('0')->wait();

        $factory->assertRan('0');
    }

    public function testAssertingProcessesRanInOrder(): void
    {
        $factory = new Factory;
        $factory->fake();

        $factory->run('git fetch');
        $factory->run('git reset --hard origin/main');
        $factory->run('composer install --no-dev');

        $factory->assertRanInOrder([
            'git fetch',
            'git reset --hard origin/main',
            fn ($process): bool => str_starts_with($process->command, 'composer install'),
        ]);
    }

    public function testAssertingProcessesRanInOrderFailsWhenOutOfOrder(): void
    {
        $this->expectException(AssertionFailedError::class);

        $factory = new Factory;
        $factory->fake();

        $factory->run('composer install');
        $factory->run('git fetch');

        $factory->assertRanInOrder(['git fetch', 'composer install']);
    }

    public function testAssertingProcessesRanInOrderFailsWhenCountDiffers(): void
    {
        $this->expectException(AssertionFailedError::class);

        $factory = new Factory;
        $factory->fake();

        $factory->run('git fetch');

        $factory->assertRanInOrder(['git fetch', 'composer install']);
    }

    public function testFakeAssertionsWithArrayCommands(): void
    {
        $factory = new Factory;
        $factory->fake();

        $factory->run(['php', 'artisan', 'migrate']);

        $factory->assertRan(['php', 'artisan', 'migrate']);
        $factory->assertRanTimes(['php', 'artisan', 'migrate'], 1);
        $factory->assertNotRan(['php', 'artisan', 'migrate:rollback']);
        $factory->assertDidntRun(['php', 'artisan', 'migrate:rollback']);
        $factory->assertRanInOrder([['php', 'artisan', 'migrate']]);
    }

    public function testAssertingThatNothingRan(): void
    {
        $factory = new Factory;

        $factory->fake();

        $factory->assertNothingRan();
    }

    public function testProcessWithMultipleEnvironmentVariablesAndSequences(): void
    {
        $factory = new Factory;

        $factory->fake([
            'printenv TEST_VAR OTHER_VAR' => $factory->sequence()
                ->push("test_value\nother_value")
                ->push("new_test_value\nnew_other_value"),
        ]);

        $result = $factory->env([
            'TEST_VAR' => 'test_value',
            'OTHER_VAR' => 'other_value',
        ])->run('printenv TEST_VAR OTHER_VAR');

        $this->assertTrue($result->successful());
        $this->assertSame("test_value\nother_value\n", $result->output());

        $result = $factory->env([
            'TEST_VAR' => 'new_test_value',
            'OTHER_VAR' => 'new_other_value',
        ])->run('printenv TEST_VAR OTHER_VAR');

        $this->assertTrue($result->successful());
        $this->assertSame("new_test_value\nnew_other_value\n", $result->output());

        $factory->assertRanTimes(function ($process): bool {
            return str_contains($process->command, 'printenv TEST_VAR OTHER_VAR');
        }, 2);
    }

    public function testPendingProcessIsMacroable(): void
    {
        PendingProcess::macro('withTestEnvironment', function () {
            return $this->env(['TEST_VAR' => 'test_value']);
        });

        try {
            $factory = new Factory;
            $factory->fake();

            $factory->timeout(10)->withTestEnvironment()->run('printenv TEST_VAR');

            $factory->assertRan(function ($process): bool {
                return $process->environment === ['TEST_VAR' => 'test_value'] && $process->timeout === 10;
            });
        } finally {
            PendingProcess::flushMacros();
        }
    }

    protected function ls()
    {
        return windows_os() ? 'dir' : 'ls';
    }
}
