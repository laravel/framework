<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Console\Signals;
use Illuminate\Foundation\Console\ServeCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Console\Input\ArrayInput;

class ServeCommandTest extends TestCase
{
    /**
     * The signal availability resolver in place before the test ran.
     *
     * @var (callable(): bool)|null
     */
    protected $originalAvailabilityResolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalAvailabilityResolver = (new ReflectionProperty(Signals::class, 'availabilityResolver'))
            ->getValue();
    }

    protected function tearDown(): void
    {
        Signals::resolveAvailabilityUsing($this->originalAvailabilityResolver);

        parent::tearDown();
    }

    public function testServerRunsInProcessGroupWhenSignalsAreAvailable()
    {
        if (windows_os() || ! extension_loaded('pcntl') || ! extension_loaded('posix')) {
            $this->markTestSkipped('Requires the pcntl and posix extensions.');
        }

        Signals::resolveAvailabilityUsing(fn () => true);

        $this->assertTrue($this->serveCommandWithWorkers(4)->runsInProcessGroupForTesting());
    }

    public function testServerDoesNotRunInProcessGroupWhenSignalsAreUnavailable()
    {
        Signals::resolveAvailabilityUsing(fn () => false);

        $this->assertFalse($this->serveCommandWithWorkers(4)->runsInProcessGroupForTesting());
    }

    public function testServerDoesNotRunInProcessGroupWithoutWorkers()
    {
        Signals::resolveAvailabilityUsing(fn () => true);

        $this->assertFalse($this->serveCommandWithWorkers(false)->runsInProcessGroupForTesting());
    }

    protected function serveCommandWithWorkers($workers)
    {
        $command = new class extends ServeCommand
        {
            public function runsInProcessGroupForTesting()
            {
                return $this->runsInProcessGroup();
            }
        };

        (fn () => $this->phpServerWorkers = $workers)->call($command);

        return $command;
    }

    #[DataProvider('hostAndPortProvider')]
    public function testHostAndPortParsing($host, $expectedHost, $expectedPort)
    {
        $command = new class extends ServeCommand
        {
            public function getHostAndPortForTesting()
            {
                return $this->getHostAndPort();
            }
        };

        $command->setInput(new ArrayInput(['--host' => $host], $command->getDefinition()));

        $this->assertSame([$expectedHost, $expectedPort], $command->getHostAndPortForTesting());
    }

    public static function hostAndPortProvider()
    {
        return [
            'hostname with port' => ['localhost:8888', 'localhost', '8888'],
            'IPv4 address with port' => ['127.0.0.1:8888', '127.0.0.1', '8888'],
            'IPv6 address with port' => ['[::1]:8888', '[::1]', '8888'],
            'hostname without port' => ['localhost', 'localhost', null],
            'IPv6 address without port' => ['[::1]', '[::1]', null],
        ];
    }
}
