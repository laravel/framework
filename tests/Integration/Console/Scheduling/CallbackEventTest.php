<?php

namespace Illuminate\Tests\Integration\Console\Scheduling;

use Exception;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Support\Stringable;
use Illuminate\Tests\Console\Fixtures\FakeEventMutex;
use Orchestra\Testbench\TestCase;

final class CallbackEventTest extends TestCase
{
    private EventMutex $mutex;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mutex = new FakeEventMutex;
    }

    public function testDefaultResultIsSuccess(): void
    {
        $success = null;

        $event = (new CallbackEvent($this->mutex, function (): void {
        }))->onSuccess(function () use (&$success): void {
            $success = true;
        })->onFailure(function () use (&$success): void {
            $success = false;
        });

        $event->run($this->app);

        $this->assertTrue($success);
    }

    public function testFalseResponseIsFailure(): void
    {
        $success = null;

        $event = (new CallbackEvent($this->mutex, function (): bool {
            return false;
        }))->onSuccess(function () use (&$success): void {
            $success = true;
        })->onFailure(function () use (&$success): void {
            $success = false;
        });

        $event->run($this->app);

        $this->assertFalse($success);
    }

    public function testExceptionIsFailure(): void
    {
        $success = null;

        $event = (new CallbackEvent($this->mutex, function (): never {
            throw new Exception;
        }))->onSuccess(function () use (&$success): void {
            $success = true;
        })->onFailure(function () use (&$success): void {
            $success = false;
        });

        try {
            $event->run($this->app);
        } catch (Exception) {
        }

        $this->assertFalse($success);
    }

    public function testExceptionBubbles(): void
    {
        $event = new CallbackEvent($this->mutex, function (): never {
            throw new Exception;
        });

        $this->expectException(Exception::class);

        $event->run($this->app);
    }

    public function testExceptionIsNotRethrownOnSubsequentRuns(): void
    {
        $runs = 0;
        $success = null;

        $event = (new CallbackEvent($this->mutex, function () use (&$runs): void {
            if (++$runs === 1) {
                throw new Exception('First run failed.');
            }
        }))->onSuccess(function () use (&$success): void {
            $success = true;
        })->onFailure(function () use (&$success): void {
            $success = false;
        });

        try {
            $event->run($this->app);
        } catch (Exception) {
        }

        $this->assertFalse($success);

        $event->run($this->app);

        $this->assertSame(2, $runs);
        $this->assertTrue($success);
    }

    public function testOnSuccessCallbackCanReceiveEvent(): void
    {
        $callbackEvent = null;

        $event = (new CallbackEvent($this->mutex, function (): void {
        }))->onSuccess(function (CallbackEvent $event) use (&$callbackEvent): void {
            $callbackEvent = $event;
        });

        $event->run($this->app);

        $this->assertSame($event, $callbackEvent);
    }

    public function testOnFailureCallbackCanReceiveEvent(): void
    {
        $callbackEvent = null;

        $event = (new CallbackEvent($this->mutex, function (): bool {
            return false;
        }))->onFailure(function (CallbackEvent $event) use (&$callbackEvent): void {
            $callbackEvent = $event;
        });

        $event->run($this->app);

        $this->assertSame($event, $callbackEvent);
    }

    public function testOutputCallbackCanReceiveEvent(): void
    {
        $callbackEvent = null;
        $outputValue = null;

        $event = (new CallbackEvent($this->mutex, function (): void {
        }))->onSuccess(function (Stringable $output, CallbackEvent $event) use (&$callbackEvent, &$outputValue): void {
            $callbackEvent = $event;
            $outputValue = (string) $output;
        });

        $event->run($this->app);

        $this->assertSame($event, $callbackEvent);
        $this->assertSame('', $outputValue);
    }
}
