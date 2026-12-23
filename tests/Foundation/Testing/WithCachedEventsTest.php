<?php

namespace Illuminate\Tests\Foundation\Testing;

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Support\Providers\EventServiceProvider;
use Illuminate\Foundation\Testing\CachedState;
use Illuminate\Foundation\Testing\WithCachedEvents;
use PHPUnit\Framework\TestCase;

final class WithCachedEventsTest extends TestCase
{
    protected function tearDown(): void
    {
        CachedState::$cachedEvents = null;
        EventServiceProvider::alwaysUseDiscoveredEvents(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    public function testEventsAreDiscoveredOnceAndStillRegisteredOnLaterApplications(): void
    {
        $first = $this->makeProvider();
        $this->assertSame(WithCachedEventsTestProvider::DISCOVERED, $first->getEvents());

        $this->makeTestCase($first)->setUpWithCachedEvents();

        $this->assertSame(
            [WithCachedEventsTestProvider::class => WithCachedEventsTestProvider::DISCOVERED],
            CachedState::$cachedEvents,
        );

        $second = $this->makeProvider();

        $this->assertSame(WithCachedEventsTestProvider::DISCOVERED, $second->getEvents());
        $this->assertSame(1, $first->discoveries);
        $this->assertSame(0, $second->discoveries);

        $this->makeTestCase($second)->tearDownWithCachedEvents();

        $third = $this->makeProvider();

        $this->assertSame(WithCachedEventsTestProvider::DISCOVERED, $third->getEvents());
        $this->assertSame(1, $third->discoveries);
    }

    public function testEventsAreNotCachedBeforeAProviderHasDiscoveredThem(): void
    {
        $provider = $this->makeProvider();

        $this->makeTestCase($provider)->setUpWithCachedEvents();

        $this->assertNull(CachedState::$cachedEvents);

        $this->assertSame(WithCachedEventsTestProvider::DISCOVERED, $provider->getEvents());
        $this->assertSame(1, $provider->discoveries);
    }

    public function testProvidersWithoutCachedEventsStillDiscoverThem(): void
    {
        CachedState::$cachedEvents = ['App\Providers\OtherEventServiceProvider' => []];

        $this->makeTestCase($this->makeProvider())->setUpWithCachedEvents();

        $provider = $this->makeProvider();

        $this->assertSame(WithCachedEventsTestProvider::DISCOVERED, $provider->getEvents());
        $this->assertSame(1, $provider->discoveries);
    }

    public function testListenersAreMergedWithTheCachedEvents(): void
    {
        $first = $this->makeProvider();
        $first->getEvents();
        $this->makeTestCase($first)->setUpWithCachedEvents();

        $second = $this->makeProvider(['EventTwo' => ['ListenerThree']]);

        $this->assertSame([
            'EventOne' => ['ListenerOne', 'ListenerTwo'],
            'EventTwo' => ['ListenerThree'],
        ], $second->getEvents());
    }

    protected function makeProvider(array $listen = []): WithCachedEventsTestProvider
    {
        $app = new Application(__DIR__);
        $app->instance('files', new Filesystem);

        Container::setInstance($app);

        $provider = new WithCachedEventsTestProvider($app);
        $provider->listen = $listen;

        $app->register($provider);

        return $provider;
    }

    protected function makeTestCase(WithCachedEventsTestProvider $provider): object
    {
        return new class($provider->app())
        {
            use WithCachedEvents {
                setUpWithCachedEvents as public;
                tearDownWithCachedEvents as public;
            }

            public function __construct(public Application $app)
            {
            }
        };
    }
}

class WithCachedEventsTestProvider extends EventServiceProvider
{
    public const DISCOVERED = ['EventOne' => ['ListenerOne', 'ListenerTwo']];

    public int $discoveries = 0;

    public $listen = [];

    public function app(): Application
    {
        return $this->app;
    }

    public function shouldDiscoverEvents(): bool
    {
        return true;
    }

    public function discoverEvents(): array
    {
        $this->discoveries++;

        return self::DISCOVERED;
    }
}
