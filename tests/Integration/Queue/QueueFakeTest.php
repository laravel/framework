<?php

namespace Illuminate\Tests\Integration\Queue;

use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Orchestra\Testbench\TestCase;

final class QueueFakeTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('queue.default', 'sync');
    }

    public function testFakeFor(): void
    {
        Queue::fakeFor(function (): void {
            Queue::push(new QueueFakeTestJob);
            Queue::assertPushed(QueueFakeTestJob::class);
        });
    }

    public function testFakeExceptFor(): void
    {
        Queue::fakeExceptFor(function (): void {
            Queue::push(new QueueFakeTestJob);
            Queue::push(new QueueFakeOtherTestJob);

            Queue::assertNotPushed(QueueFakeTestJob::class);
            Queue::assertPushed(QueueFakeOtherTestJob::class);
        }, [QueueFakeTestJob::class]);
    }

    public function testFakeExcept(): void
    {
        $fake = Queue::fakeExcept([QueueFakeTestJob::class]);

        $this->assertInstanceOf(QueueFake::class, $fake);
    }

    public function testFakeForReturnValue(): void
    {
        $result = Queue::fakeFor(function (): string {
            return 'test-value';
        });

        $this->assertSame('test-value', $result);
    }

    public function testFakeExceptForReturnValue(): void
    {
        $result = Queue::fakeExceptFor(function (): string {
            return 'test-value';
        }, []);

        $this->assertSame('test-value', $result);
    }
}

class QueueFakeTestJob
{
    use Queueable;

    public function handle(): void
    {
        //
    }
}

class QueueFakeOtherTestJob
{
    use Queueable;

    public function handle(): void
    {
        //
    }
}
