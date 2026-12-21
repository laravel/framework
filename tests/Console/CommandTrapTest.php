<?php

namespace Illuminate\Tests\Console;

use Illuminate\Console\Command;
use Illuminate\Console\Signals;
use Illuminate\Tests\Console\Fixtures\FakeSignalsRegistry;
use PHPUnit\Framework\TestCase;

final class CommandTrapTest extends TestCase
{
    private ?FakeSignalsRegistry $registry = null;

    private ?Signals $signals = null;

    private ?string $state = null;

    protected function setUp(): void
    {
        Signals::resolveAvailabilityUsing(fn (): bool => true);

        $this->registry = new FakeSignalsRegistry();
        $this->state = null;
    }

    public function testTrapWhenAvailable(): void
    {
        $command = $this->createCommand();

        $command->trap('my-signal', function (): void {
            $this->state = 'taylorotwell';
        });

        $this->registry->handle('my-signal');

        $this->assertSame('taylorotwell', $this->state);
    }

    public function testTrapWhenNotAvailable(): void
    {
        Signals::resolveAvailabilityUsing(fn (): bool => false);

        $command = $this->createCommand();

        $command->trap('my-signal', function (): void {
            $this->state = 'taylorotwell';
        });

        $this->registry->handle('my-signal');

        $this->assertNull($this->state);
    }

    public function testUntrap(): void
    {
        $command = $this->createCommand();

        $command->trap('my-signal', function (): void {
            $this->state = 'taylorotwell';
        });

        $command->untrap();

        $this->registry->handle('my-signal');

        $this->assertNull($this->state);
    }

    public function testNestedTraps(): void
    {
        $a = $this->createCommand();
        $a->trap('my-signal', fn () => $this->state .= '1');

        $b = $this->createCommand();
        $b->trap('my-signal', fn () => $this->state .= '2');

        $c = $this->createCommand();
        $c->trap('my-signal', fn () => $this->state .= '3');

        $this->state = '';
        $this->registry->handle('my-signal');
        $this->assertSame('321', $this->state);

        $c->untrap();
        $this->state = '';
        $this->registry->handle('my-signal');
        $this->assertSame('21', $this->state);

        $d = $this->createCommand();
        $d->trap('my-signal', fn () => $this->state .= '3');

        $this->state = '';
        $this->registry->handle('my-signal');
        $this->assertSame('321', $this->state);

        $d->untrap();
        $this->state = '';
        $this->registry->handle('my-signal');
        $this->assertSame('21', $this->state);

        $b->untrap();
        $this->state = '';
        $this->registry->handle('my-signal');
        $this->assertSame('1', $this->state);

        $a->untrap();
        $this->state = '';
        $this->registry->handle('my-signal');
        $this->assertSame('', $this->state);
    }

    protected function createCommand(): Command
    {
        $command = new Command;
        $registry = $this->registry;

        (fn (): Signals => $this->signals = new Signals($registry))->call($command);

        return $command;
    }
}
