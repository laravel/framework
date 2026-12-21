<?php

namespace Illuminate\Tests\Console;

use Illuminate\Console\Signals;
use Illuminate\Tests\Console\Fixtures\FakeSignalsRegistry;
use PHPUnit\Framework\TestCase;

final class SignalsTest extends TestCase
{
    private FakeSignalsRegistry $registry;

    private ?Signals $signals = null;

    private ?string $state = null;

    protected function setUp(): void
    {
        $this->registry = new FakeSignalsRegistry();
        $this->signals = new Signals($this->registry);
    }

    protected function tearDown(): void
    {
        $this->state = null;
    }

    public function testRegister(): void
    {
        $this->signals->register('my-signal', function (): void {
            $this->state .= 'otwell';
        });

        $this->signals->register('my-signal', function (): void {
            $this->state = 'taylor';
        });

        $this->registry->handle('my-signal');

        $this->assertSame('taylorotwell', $this->state);
    }

    public function testUnregister(): void
    {
        $this->signals->register('my-signal', function (): void {
            $this->state .= 'otwell';
        });

        $this->signals->register('my-signal', function (): void {
            $this->state = 'taylor';
        });

        $this->signals->unregister();

        $this->registry->handle('my-signal');

        $this->assertNull($this->state);
    }
}
