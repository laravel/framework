<?php

namespace Illuminate\Tests\Integration\Events;

use Illuminate\Events\CallQueuedListener;
use Illuminate\Events\InvokeQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Laravel\SerializableClosure\SerializableClosure;
use Orchestra\Testbench\TestCase;

use function call_user_func;
use function is_callable;

final class QueuedClosureListenerTest extends TestCase
{
    public function testAnonymousQueuedListenerIsQueued(): void
    {
        Bus::fake();

        Event::listen(\Illuminate\Events\queueable(function (TestEvent $event): void {
            //
        })->catch(function (TestEvent $event): void {
            //
        })->onConnection(null)->onQueue(null));

        Event::dispatch(new TestEvent);

        Bus::assertDispatched(CallQueuedListener::class, function ($job): bool {
            return $job->class == InvokeQueuedClosure::class;
        });
    }

    public function testAnonymousQueuedListenerIsQueuedOnMessageGroup(): void
    {
        $messageGroup = 'group-1';

        Bus::fake();

        Event::listen(\Illuminate\Events\queueable(function (TestEvent $event): void {
            //
        })->catch(function (TestEvent $event): void {
            //
        })->onConnection(null)->onQueue(null)->onGroup($messageGroup));

        Event::dispatch(new TestEvent);

        Bus::assertDispatched(CallQueuedListener::class, function ($job) use ($messageGroup): bool {
            return $job->messageGroup == $messageGroup;
        });
    }

    public function testAnonymousQueuedListenerIsQueuedWithDeduplicator(): void
    {
        $deduplicator = fn ($payload, $queue): string => 'deduplicator-1';

        Bus::fake();

        Event::listen(\Illuminate\Events\queueable(function (TestEvent $event): void {
            //
        })->catch(function (TestEvent $event): void {
            //
        })->onConnection(null)->onQueue(null)->withDeduplicator($deduplicator));

        Event::dispatch(new TestEvent);

        Bus::assertDispatched(CallQueuedListener::class, function ($job): bool {
            $this->assertInstanceOf(SerializableClosure::class, $job->deduplicator);

            return is_callable($job->deduplicator) && call_user_func($job->deduplicator, '', null) === 'deduplicator-1';
        });
    }
}

class TestEvent
{
    //
}
