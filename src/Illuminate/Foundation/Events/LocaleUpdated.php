<?php

namespace Illuminate\Foundation\Events;

class LocaleUpdated
{
    /**
     * Create a new event instance.
     *
     * @param  string  $locale  The new locale.
     * @param  ?string  $previousLocale  The previous locale.
     */
    public function __construct(
        public $locale,
        public $previousLocale = null,
    ) {
    }
}
