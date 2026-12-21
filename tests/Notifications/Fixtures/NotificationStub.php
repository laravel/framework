<?php

namespace Illuminate\Tests\Notifications\Fixtures;

use Illuminate\Notifications\Notification;

class NotificationStub extends Notification
{
    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }
}
