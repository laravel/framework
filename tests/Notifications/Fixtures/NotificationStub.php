<?php

namespace Illuminate\Tests\Notifications\Fixtures;

use Illuminate\Notifications\Notification;

class NotificationStub extends Notification
{
    public function via($notifiable): array
    {
        return ['mail'];
    }
}
