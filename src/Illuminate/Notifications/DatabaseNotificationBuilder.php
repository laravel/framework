<?php

namespace Illuminate\Notifications;

use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModel of \Illuminate\Notifications\DatabaseNotification
 *
 * @extends \Illuminate\Database\Eloquent\Builder<TModel>
 */
class DatabaseNotificationBuilder extends Builder
{
    /**
     * Only include read notifications.
     *
     * @return $this
     */
    public function read()
    {
        return $this->whereNotNull('read_at');
    }

    /**
     * Only include unread notifications.
     *
     * @return $this
     */
    public function unread()
    {
        return $this->whereNull('read_at');
    }
}
