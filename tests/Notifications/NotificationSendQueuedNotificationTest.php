<?php

namespace Illuminate\Tests\Notifications;

use Illuminate\Contracts\Database\ModelIdentifier;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Attributes\CountCrashesAsExceptions;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Support\Collection;
use Illuminate\Tests\Notifications\Fixtures\Models\NotifiableUser;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\TestCase;

class NotificationSendQueuedNotificationTest extends TestCase
{
    use VerifiesDoubles;

    public function testNotificationsCanBeSent(): void
    {
        $notification = new TestNotification;
        $job = new SendQueuedNotifications('notifiables', $notification);
        $manager = Double::for(ChannelManager::class);
        $manager->expects('sendNow')->with(Argument::all(function ($notifiables, $notification, $channels): bool {
            return $notifiables instanceof Collection && $notifiables->toArray() === ['notifiables']
                && $notification instanceof TestNotification
                && $channels === null;
        }));
        $job->handle($manager);
    }

    public function testSerializationOfNotifiableModel(): void
    {
        $identifier = new ModelIdentifier(NotifiableUser::class, [null], [], null);
        $serializedIdentifier = serialize($identifier);

        $job = new SendQueuedNotifications(new NotifiableUser, new TestNotification);
        $serialized = serialize($job);

        $this->assertStringContainsString($serializedIdentifier, $serialized);
    }

    public function testSerializationOfNormalNotifiable(): void
    {
        $notifiable = new AnonymousNotifiable;
        $serializedNotifiable = serialize($notifiable);

        $job = new SendQueuedNotifications($notifiable, new TestNotification);
        $serialized = serialize($job);

        $this->assertStringContainsString($serializedNotifiable, $serialized);
    }

    public function testNotificationCanSetMaxExceptions(): void
    {
        $notifiable = new NotifiableUser;
        $notification = new class
        {
            public $maxExceptions = 23;
        };

        $job = new SendQueuedNotifications($notifiable, $notification);

        $this->assertEquals(23, $job->maxExceptions);
    }

    public function testNotificationRespectsFailOnTimeoutAttribute(): void
    {
        $job = new SendQueuedNotifications(new NotifiableUser, new FailOnTimeoutNotification);

        $this->assertTrue($job->failOnTimeout);
    }

    public function testNotificationRespectsCountCrashesAsExceptions(): void
    {
        $this->assertTrue((new SendQueuedNotifications(new NotifiableUser, new CountCrashesAttributeNotification))->countCrashesAsExceptions);
        $this->assertTrue((new SendQueuedNotifications(new NotifiableUser, new CountCrashesPropertyNotification))->countCrashesAsExceptions);
        $this->assertFalse((new SendQueuedNotifications(new NotifiableUser, new TestNotification))->countCrashesAsExceptions);
    }
}

class TestNotification extends Notification
{
}

#[FailOnTimeout]
class FailOnTimeoutNotification extends Notification
{
}

#[CountCrashesAsExceptions]
class CountCrashesAttributeNotification extends Notification
{
}

class CountCrashesPropertyNotification extends Notification
{
    public $countCrashesAsExceptions = true;
}
