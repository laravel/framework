<?php

namespace Illuminate\Tests\Integration\Notifications;

use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Tests\Notifications\Fixtures\NotificationStub;
use Orchestra\Testbench\Attributes\DefineDatabase;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase;

#[WithMigration('laravel', 'notifications')]
class DatabaseNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[DefineDatabase('defineDatabaseAndConvertUserIdToUuid')]
    public function testAssertSentToWhenNotifiableHasStringableKey()
    {
        Notification::fake();

        $user = UuidUserFactoryStub::new()->create();

        $user->notify(new NotificationStub);

        Notification::assertSentTo($user, NotificationStub::class, function ($notification, $channels, $notifiable) use ($user) {
            return $notifiable === $user;
        });
    }

    public function testReadAndUnreadNotificationsCanBeQueried()
    {
        $user = NotifiableUserStub::forceCreate([
            'name' => 'Taylor',
            'email' => 'taylor@laravel.com',
            'password' => 'secret',
        ]);

        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'read', 'data' => [], 'read_at' => now()]);
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'unread', 'data' => []]);

        $this->assertSame(['read'], $user->readNotifications->pluck('type')->all());
        $this->assertSame(['unread'], $user->unreadNotifications->pluck('type')->all());
        $this->assertSame(['read'], $user->notifications()->read()->pluck('type')->all());
        $this->assertSame(['unread'], $user->notifications()->unread()->pluck('type')->all());

        $this->assertTrue($user->readNotifications->first()->read());
        $this->assertTrue($user->unreadNotifications->first()->unread());
    }

    /**
     * Define database and convert User's ID to UUID.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineDatabaseAndConvertUserIdToUuid($app): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('id')->change();
        });
    }
}

class NotifiableUserStub extends \Illuminate\Foundation\Auth\User
{
    use Notifiable;

    protected $table = 'users';
}

class UuidUserFactoryStub extends \Orchestra\Testbench\Factories\UserFactory
{
    protected $model = UuidUserStub::class;
}

class UuidUserStub extends \Illuminate\Foundation\Auth\User
{
    use HasUuids, Notifiable;

    protected $table = 'users';

    #[\Override]
    public function casts()
    {
        return array_merge(parent::casts(), ['id' => AsStringable::class]);
    }
}
