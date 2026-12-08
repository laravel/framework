<?php

namespace Illuminate\Notifications;

class Action
{
    /**
     * Create a new action instance.
     *
     * @param  string  $text  The action text.
     * @param  string  $url  The action URL.
     */
    public function __construct(
        public $text,
        public $url,
    ) {
    }
}
