<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Console\Signals;
use Illuminate\Foundation\Console\ServeCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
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
        $this->originalAvailabilityResolver = (new ReflectionProperty(Signals::class, 'availabilityResolver'))
            ->getValue();
    }

    protected function tearDown(): void
    {
        Signals::resolveAvailabilityUsing($this->originalAvailabilityResolver);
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

    public static function hostAndPortProvider(): array
    {
        return [
            'hostname with port' => ['localhost:8888', 'localhost', '8888'],
            'IPv4 address with port' => ['127.0.0.1:8888', '127.0.0.1', '8888'],
            'IPv6 address with port' => ['[::1]:8888', '[::1]', '8888'],
            'hostname without port' => ['localhost', 'localhost', null],
            'IPv6 address without port' => ['[::1]', '[::1]', null],
        ];
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    #[RequiresPhpExtension('pcntl')]
    #[RequiresPhpExtension('posix')]
    public function testServerRunsInItsOwnProcessGroupWhenSignalsAreAvailable()
    {
        Signals::resolveAvailabilityUsing(fn (): bool => true);

        $this->assertTrue($this->commandWithWorkers()->runsInProcessGroupForTesting());
    }

    #[RequiresPhpExtension('pcntl')]
    #[RequiresPhpExtension('posix')]
    public function testServerStaysInTheCallersProcessGroupWhenSignalsAreUnavailable()
    {
        Signals::resolveAvailabilityUsing(fn (): bool => false);

        $this->assertFalse($this->commandWithWorkers()->runsInProcessGroupForTesting());
    }

    protected function commandWithWorkers()
    {
        return new class extends ServeCommand
        {
            protected $phpServerWorkers = 4;

            public function runsInProcessGroupForTesting()
            {
                return $this->runsInProcessGroup();
            }
        };
    }
}
