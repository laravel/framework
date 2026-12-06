<?php

namespace Illuminate\Tests\Support;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Foundation\Auth\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Illuminate\Tests\Notifications\Fixtures\NotificationStub;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

class SupportTestingNotificationFakeTest extends TestCase
{
    /**
     * @var \Illuminate\Support\Testing\Fakes\NotificationFake
     */
    private $fake;

    /**
     * @var \Illuminate\Tests\Notifications\Fixtures\NotificationStub
     */
    private $notification;

    /**
     * @var \Illuminate\Tests\Support\UserStub
     */
    private $user;

    protected function setUp(): void
    {
        $this->fake = new NotificationFake;
        $this->notification = new NotificationStub;
        $this->user = new UserStub;
    }

    public function testAssertSentTo()
    {
        try {
            $this->fake->assertSentTo($this->user, NotificationStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected [Illuminate\Tests\Notifications\Fixtures\NotificationStub] notification was not sent.', $e->getMessage());
        }

        $this->fake->send($this->user, new NotificationStub);

        $this->fake->assertSentTo($this->user, NotificationStub::class);
    }

    public function testAssertSentToClosure()
    {
        $this->fake->send($this->user, new NotificationStub);

        $this->fake->assertSentTo($this->user, function (NotificationStub $notification) {
            return true;
        });
    }

    public function testAssertSentOnDemand()
    {
        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        $this->fake->assertSentOnDemand(NotificationStub::class);
    }

    public function testAssertSentOnDemandClosure()
    {
        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        $this->fake->assertSentOnDemand(NotificationStub::class, function (NotificationStub $notification) {
            return true;
        });
    }

    public function testAssertSentToWithArrayOfProperties()
    {
        $this->fake->send($this->user, new NotificationWithPropertiesStub('pending'));

        $this->fake->assertSentTo($this->user, NotificationWithPropertiesStub::class, ['status' => 'pending']);
        $this->fake->assertNotSentTo($this->user, NotificationWithPropertiesStub::class, ['status' => 'complete']);
    }

    public function testAssertNotSentTo()
    {
        $this->fake->assertNotSentTo($this->user, NotificationStub::class);

        $this->fake->send($this->user, new NotificationStub);

        try {
            $this->fake->assertNotSentTo($this->user, NotificationStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The unexpected [Illuminate\Tests\Notifications\Fixtures\NotificationStub] notification was sent.', $e->getMessage());
        }
    }

    public function testAssertNotSentToClosure()
    {
        $this->fake->send($this->user, new NotificationStub);

        try {
            $this->fake->assertNotSentTo($this->user, function (NotificationStub $notification) {
                return true;
            });
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The unexpected [Illuminate\Tests\Notifications\Fixtures\NotificationStub] notification was sent.', $e->getMessage());
        }
    }

    public function testAssertNothingSent()
    {
        $this->fake->assertNothingSent();
        $this->fake->send($this->user, new NotificationStub);

        try {
            $this->fake->assertNothingSent();
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString("The following notifications were sent unexpectedly:\n\n- ".get_class(new NotificationStub), $e->getMessage());
        }
    }

    public function testAssertNothingSentTo()
    {
        $this->fake->assertNothingSentTo($this->user);
        $this->fake->send($this->user, new NotificationStub);

        try {
            $this->fake->assertNothingSentTo($this->user);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('Notifications were sent unexpectedly.', $e->getMessage());
        }
    }

    public function testAssertSentToFailsForEmptyArray()
    {
        $this->expectException(Exception::class);

        $this->fake->assertSentTo([], NotificationStub::class);
    }

    public function testAssertSentToFailsForEmptyCollection()
    {
        $this->expectException(Exception::class);

        $this->fake->assertSentTo(new Collection, NotificationStub::class);
    }

    public function testResettingNotificationId()
    {
        $this->fake->send($this->user, $this->notification);

        $id = $this->notification->id;

        $this->fake->send($this->user, $this->notification);

        $this->assertSame($id, $this->notification->id);

        $this->notification->id = null;

        $this->fake->send($this->user, $this->notification);

        $this->assertNotNull($this->notification->id);
        $this->assertNotSame($id, $this->notification->id);
    }

    public function testAssertSentTimes()
    {
        $this->fake->assertSentTimes(NotificationStub::class, 0);

        $this->fake->send($this->user, new NotificationStub);

        $this->fake->send($this->user, new NotificationStub);

        $this->fake->send(new UserStub, new NotificationStub);

        $this->fake->assertSentTimes(NotificationStub::class, 3);
    }

    public function testAssertSentToTimes()
    {
        $this->fake->assertSentToTimes($this->user, NotificationStub::class, 0);

        $this->fake->send($this->user, new NotificationStub);

        $this->fake->send($this->user, new NotificationStub);

        $this->fake->send($this->user, new NotificationStub);

        $this->fake->assertSentToTimes($this->user, NotificationStub::class, 3);
    }

    public function testAssertSentOnDemandTimes()
    {
        $this->fake->assertSentOnDemandTimes(NotificationStub::class, 0);

        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        $this->fake->assertSentOnDemandTimes(NotificationStub::class, 3);
    }

    public function testAssertSentToOnce()
    {
        $this->fake->send($this->user, new NotificationStub);

        $this->fake->assertSentToOnce($this->user, NotificationStub::class);

        $this->fake->send($this->user, new NotificationStub);

        try {
            $this->fake->assertSentToOnce($this->user, NotificationStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('Expected ['.NotificationStub::class.'] to be sent 1 times, but was sent 2 times.', $e->getMessage());
        }
    }

    public function testAssertSentOnDemandOnce()
    {
        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        $this->fake->assertSentOnDemandOnce(NotificationStub::class);

        $this->fake->send(new AnonymousNotifiable, new NotificationStub);

        try {
            $this->fake->assertSentOnDemandOnce(NotificationStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('Expected ['.NotificationStub::class.'] to be sent 1 times, but was sent 2 times.', $e->getMessage());
        }
    }

    public function testAssertSentToWhenNotifiableHasPreferredLocale()
    {
        $user = new LocalizedUserStub;

        $this->fake->send($user, new NotificationStub);

        $this->fake->assertSentTo($user, NotificationStub::class, function ($notification, $channels, $notifiable, $locale) use ($user) {
            return $notifiable === $user && $locale === 'au';
        });
    }

    public function testAssertSentToWhenNotifiableHasFalsyShouldSend()
    {
        $user = new LocalizedUserStub;

        $this->fake->send($user, new NotificationWithFalsyShouldSendStub);

        $this->fake->assertNotSentTo($user, NotificationWithFalsyShouldSendStub::class);
    }

    public function testAssertSentToWhenNotifiableHasShouldSendWhenViaIsString()
    {
        $user = new LocalizedUserStub;

        $this->fake->send($user, new NotificationWithShouldSendAndStringViaStub());

        $this->fake->assertSentTo($user, NotificationWithShouldSendAndStringViaStub::class);
    }

    public function testAfterSendingIsNotCalledByDefault()
    {
        $notification = new NotificationWithAfterSendingStub;

        $this->fake->send($this->user, $notification);

        $this->fake->assertSentTo($this->user, NotificationWithAfterSendingStub::class);
        $this->assertSame([], $notification->afterSending);
    }

    public function testAfterSendingIsCalledForEachChannelSentWhenEnabled()
    {
        $notification = new NotificationWithAfterSendingStub;

        $this->fake->afterSending()->send($this->user, $notification);

        $this->assertSame([
            ['mail', null],
            ['database', null],
        ], $notification->afterSending);
    }

    public function testAfterSendingIsNotCalledWhenShouldSendIsFalse()
    {
        $notification = new NotificationWithAfterSendingStub(shouldSend: false);

        $this->fake->afterSending()->send($this->user, $notification);

        $this->fake->assertNothingSent();
        $this->assertSame([], $notification->afterSending);
    }

    public function testAfterSendingIsCalledBeforeShouldSendIsCheckedForTheNextChannel()
    {
        $notification = new NotificationSentOnceStub;

        $this->fake->afterSending();
        $this->fake->send($this->user, $notification);
        $this->fake->send($this->user, $notification);

        $this->fake->assertSentTimes(NotificationSentOnceStub::class, 1);
        $this->fake->assertSentTo($this->user, NotificationSentOnceStub::class, function ($notification, $channels) {
            return $channels === ['mail'];
        });
    }

    public function testAfterSendingCanBeReplacedWithACallback()
    {
        $notification = new NotificationWithAfterSendingStub;
        $calls = [];

        $this->fake->afterSending(function ($notifiable, $sent, $channel) use (&$calls) {
            $calls[] = [$notifiable, $sent, $channel];
        })->send($this->user, $notification);

        $this->assertSame([
            [$this->user, $notification, 'mail'],
            [$this->user, $notification, 'database'],
        ], $calls);
        $this->assertSame([], $notification->afterSending);
    }

    public function testAfterSendingCanBeDisabledAgain()
    {
        $notification = new NotificationWithAfterSendingStub;

        $this->fake->afterSending()->afterSending(false)->send($this->user, $notification);

        $this->assertSame([], $notification->afterSending);
    }

    public function testAssertItCanSerializeAndRestoreNotifications()
    {
        $this->fake->serializeAndRestore();
        $this->fake->send($this->user, new NotificationWithSerialization('hello'));

        $this->fake->assertSentTo($this->user, NotificationWithSerialization::class, function ($notification) {
            return $notification->value === 'hello-serialized-unserialized';
        });
    }

    public function testConditionableTraitMethods()
    {
        $this->assertNull($this->fake->locale);

        $this->fake->when(true, fn ($fake) => $fake->locale('en_US'));

        $this->assertSame('en_US', $this->fake->locale);

        $this->fake->unless(false, fn ($fake) => $fake->locale('en_AU'));

        $this->assertSame('en_AU', $this->fake->locale);
    }
}

class NotificationWithFalsyShouldSendStub extends Notification
{
    public function via($notifiable)
    {
        return ['mail'];
    }

    public function shouldSend($notifiable, $channel)
    {
        return false;
    }
}

class NotificationWithShouldSendAndStringViaStub extends Notification
{
    public function via($notifiable)
    {
        return 'mail';
    }

    public function shouldSend($notifiable, $channel)
    {
        return true;
    }
}

class NotificationWithAfterSendingStub extends Notification
{
    public array $afterSending = [];

    public function __construct(public bool $shouldSend = true)
    {
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function shouldSend($notifiable, $channel)
    {
        return $this->shouldSend;
    }

    public function afterSending($notifiable, $channel, $response)
    {
        $this->afterSending[] = [$channel, $response];
    }
}

class NotificationSentOnceStub extends Notification
{
    public bool $sent = false;

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function shouldSend($notifiable, $channel)
    {
        return ! $this->sent;
    }

    public function afterSending($notifiable, $channel, $response)
    {
        $this->sent = true;
    }
}

class NotificationWithPropertiesStub extends NotificationStub
{
    public function __construct(public string $status)
    {
    }
}

class UserStub extends User
{
    //
}

class LocalizedUserStub extends User implements HasLocalePreference
{
    public function preferredLocale()
    {
        return 'au';
    }
}

class NotificationWithSerialization extends NotificationStub implements ShouldQueue
{
    use Queueable;

    public function __construct(public $value)
    {
    }

    public function __serialize(): array
    {
        return ['value' => $this->value.'-serialized'];
    }

    public function __unserialize(array $data): void
    {
        $this->value = $data['value'].'-unserialized';
    }
}
