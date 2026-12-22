<?php

namespace Illuminate\Tests\Integration\Foundation\Fixtures\EventDiscovery\Listeners;

use Illuminate\Tests\Integration\Foundation\Fixtures\EventDiscovery\Events\EventOne;
use Illuminate\Tests\Integration\Foundation\Fixtures\EventDiscovery\Events\EventTwo;

class Listener
{
    public function handle(EventOne $event): void
    {
        //
    }

    public function handleEventOne(EventOne $event): void
    {
        //
    }

    public function handleEventTwo(EventTwo $event): void
    {
        //
    }
}
