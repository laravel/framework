<?php

namespace Illuminate\Tests\Console\Concerns;

use Generator;
use Illuminate\Console\Command;
use Illuminate\Console\Concerns\InteractsWithIO;
use Illuminate\Console\OutputStyle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\BufferedOutput;

use function count;

final class InteractsWithIOTest extends TestCase
{
    #[DataProvider('iterableDataProvider')]
    public function testWithProgressBarIterable(array $iterable): void
    {
        $command = new CommandInteractsWithIO;
        $bufferedOutput = new BufferedOutput();
        $command->setOutput(new OutputStyle(new ArgvInput(), $bufferedOutput));

        $calledTimes = 0;
        $result = $command->withProgressBar($iterable, function ($value, $bar, $key) use (&$calledTimes, $iterable): void {
            $this->assertInstanceOf(ProgressBar::class, $bar);
            $this->assertSame(array_values($iterable)[$calledTimes], $value);
            $this->assertSame(array_keys($iterable)[$calledTimes], $key);
            $calledTimes++;
        });

        $this->assertSame(count($iterable), $calledTimes);
        $this->assertSame($iterable, $result);
    }

    public static function iterableDataProvider(): Generator
    {
        yield [['a', 'b', 'c']];

        yield [['foo' => 'a', 'bar' => 'b', 'baz' => 'c']];
    }

    public function testWithProgressBarInteger(): void
    {
        $command = new CommandInteractsWithIO;
        $bufferedOutput = new BufferedOutput();
        $command->setOutput(new OutputStyle(new ArgvInput(), $bufferedOutput));

        $totalSteps = 5;

        $called = false;
        $command->withProgressBar($totalSteps, function ($bar) use (&$called): void {
            $this->assertInstanceOf(ProgressBar::class, $bar);
            $called = true;
        });

        $this->assertTrue($called);
    }
}

class CommandInteractsWithIO extends Command
{
    use InteractsWithIO;
}
