<?php

namespace Illuminate\Tests\Integration\Queue;

use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Orchestra\Testbench\Attributes\WithMigration;

#[WithMigration('queue')]
final class MonitorCommandTest extends QueueTestCase
{
    public function testQueueBusyEventIncludesQueueMetrics(): void
    {
        Event::fake([QueueBusy::class]);

        $queue = Queue::connection('database');
        $queue->pushOn('emails', 'SendEmail');
        $queue->pop('emails');

        $this->travel(10)->seconds();

        $oldestPending = now()->timestamp;
        $queue->pushOn('emails', 'SendEmail');

        $this->travel(10)->seconds();

        $queue->pushOn('emails', 'SendEmail');
        $queue->laterOn('emails', 60, 'SendEmail');
        $queue->laterOn('emails', 60, 'SendEmail');
        $queue->laterOn('emails', 60, 'SendEmail');

        $this->artisan('queue:monitor database:emails --max=6')->assertSuccessful();

        Event::assertDispatched(QueueBusy::class, function (QueueBusy $event) use ($oldestPending) {
            return $event->size === 6
                && $event->pending === 2
                && $event->delayed === 3
                && $event->reserved === 1
                && $event->oldestPending === $oldestPending;
        });
    }
}
