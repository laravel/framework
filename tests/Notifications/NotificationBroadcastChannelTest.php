<?php

namespace Illuminate\Tests\Notifications;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Notifications\Channels\BroadcastChannel;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\TestCase;
use stdClass;

final class NotificationBroadcastChannelTest extends TestCase
{
    use VerifiesDoubles;

    public function testDatabaseChannelCreatesDatabaseRecordWithProperData()
    {
        $notification = new NotificationBroadcastChannelTestNotification;
        $notification->id = 1;
        $notifiable = new stdClass;

        $events = Double::for(Dispatcher::class);
        $events->expects('dispatch')->with(Argument::type(BroadcastNotificationCreated::class));
        $channel = new BroadcastChannel($events);
        $channel->send($notifiable, $notification);
    }

    public function testNotificationIsBroadcastedOnCustomChannels()
    {
        $notification = new CustomChannelsTestNotification;
        $notification->id = 1;
        $notifiable = new stdClass;

        $event = new BroadcastNotificationCreated(
            $notifiable, $notification, $notification->toArray($notifiable)
        );

        $channels = $event->broadcastOn();

        $this->assertEquals(new PrivateChannel('custom-channel'), $channels[0]);
    }

    public function testNotificationIsBroadcastedWithCustomEventName()
    {
        $notification = new CustomEventNameTestNotification;
        $notification->id = 1;
        $notifiable = new stdClass;

        $event = new BroadcastNotificationCreated(
            $notifiable, $notification, $notification->toArray($notifiable)
        );

        $eventName = $event->broadcastType();

        $this->assertSame('custom.type', $eventName);
    }

    public function testNotificationIsBroadcastedWithCustomDataType()
    {
        $notification = new CustomEventNameTestNotification;
        $notification->id = 1;
        $notifiable = new stdClass;

        $event = new BroadcastNotificationCreated(
            $notifiable, $notification, $notification->toArray($notifiable)
        );

        $data = $event->broadcastWith();

        $this->assertSame('custom.type', $data['type']);
    }

    public function testNotificationIsBroadcastedNow()
    {
        $notification = new TestNotificationBroadCastedNow;
        $notification->id = 1;
        $notifiable = new stdClass;

        $events = Double::for(Dispatcher::class);
        $events->expects('dispatch')->with(Argument::satisfies(function ($event): bool {
            return $event->connection === 'sync';
        }));
        $channel = new BroadcastChannel($events);
        $channel->send($notifiable, $notification);
    }

    public function testNotificationIsBroadcastedWithCustomAdditionalPayload()
    {
        $notification = new CustomBroadcastWithTestNotification;
        $notification->id = 1;
        $notifiable = new stdClass;

        $event = new BroadcastNotificationCreated(
            $notifiable, $notification, $notification->toArray($notifiable)
        );

        $data = $event->broadcastWith();

        $this->assertArrayHasKey('additional', $data);
    }

    public function testNotificationIsNotEncryptedByDefault()
    {
        $event = new BroadcastNotificationCreated(
            new stdClass, new NotificationBroadcastChannelTestNotification
        );

        $this->assertFalse($event->shouldBeEncrypted);
    }
}

class NotificationBroadcastChannelTestNotification extends Notification
{
    /**
     * @return array<string, int>
     */
    public function toArray($notifiable): array
    {
        return ['invoice_id' => 1];
    }
}

class CustomChannelsTestNotification extends Notification
{
    /**
     * @return array<string, int>
     */
    public function toArray($notifiable): array
    {
        return ['invoice_id' => 1];
    }

    /**
     * @return PrivateChannel[]
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('custom-channel')];
    }
}

class CustomEventNameTestNotification extends Notification
{
    /**
     * @return array<string, int>
     */
    public function toArray($notifiable): array
    {
        return ['invoice_id' => 1];
    }

    public function broadcastType(): string
    {
        return 'custom.type';
    }
}

class TestNotificationBroadCastedNow extends Notification
{
    /**
     * @return array<string, int>
     */
    public function toArray($notifiable): array
    {
        return ['invoice_id' => 1];
    }

    public function toBroadcast()
    {
        return (new BroadcastMessage([]))->onConnection('sync');
    }
}

class CustomBroadcastWithTestNotification extends Notification
{
    /**
     * @return array<string, int>
     */
    public function toArray($notifiable): array
    {
        return ['invoice_id' => 1];
    }

    /**
     * @return array<string, int|string>
     */
    public function broadcastWith(): array
    {
        return ['id' => 1, 'type' => 'custom', 'additional' => 'custom'];
    }
}
