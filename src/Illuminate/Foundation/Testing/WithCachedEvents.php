<?php

namespace Illuminate\Foundation\Testing;

use Illuminate\Foundation\Support\Providers\EventServiceProvider;

use function is_null;

trait WithCachedEvents
{
    /**
     * After discovering the events once, we can cache them for the remaining tests.
     */
    protected function setUpWithCachedEvents(): void
    {
        if ((CachedState::$cachedEvents ?? null) === null) {
            $events = [];

            foreach ($this->app->getProviders(EventServiceProvider::class) as $provider) {
                if (! is_null($discovered = $provider->lastDiscoveredEvents())) {
                    $events[$provider::class] = $discovered;
                }
            }

            if ($events === []) {
                return;
            }

            CachedState::$cachedEvents = $events;
        }

        $this->markEventsCached();
    }

    /**
     * Reset the event service provider so it's not defaulting to the cached events.
     *
     * This is helpful if some of the tests in the suite apply this trait while others do not.
     */
    protected function tearDownWithCachedEvents(): void
    {
        EventServiceProvider::alwaysUseDiscoveredEvents(null);
    }

    /**
     * Inform the event service providers to use the cached events instead of discovering them.
     */
    protected function markEventsCached(): void
    {
        EventServiceProvider::alwaysUseDiscoveredEvents(
            static fn (EventServiceProvider $provider) => CachedState::$cachedEvents[$provider::class] ?? null
        );
    }
}
