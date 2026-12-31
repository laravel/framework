<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Config\Repository as Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Providers\FoundationServiceProvider;
use Illuminate\Notifications\NotificationServiceProvider;
use Illuminate\Pagination\PaginationServiceProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Testing\ParallelTesting;
use Illuminate\Testing\ParallelTestingServiceProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class FoundationBootConsoleProvidersTest extends TestCase
{
    protected function setUp(): void
    {
        ServiceProvider::$publishes = [];
        ServiceProvider::$publishGroups = [];
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
    }

    public function testPaginationViewsArePublishedWhenRunningInConsole(): void
    {
        $this->bootProvider(PaginationServiceProvider::class);

        $this->assertContains('laravel-pagination', ServiceProvider::publishableGroups());
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(PaginationServiceProvider::class, 'laravel-pagination'));
    }

    public function testPaginationViewsAreNotPublishedWhenNotRunningInConsole(): void
    {
        $this->bootProvider(PaginationServiceProvider::class, false);

        $this->assertNotContains('laravel-pagination', ServiceProvider::publishableGroups());
    }

    public function testNotificationViewsArePublishedWhenRunningInConsole(): void
    {
        $this->bootProvider(NotificationServiceProvider::class);

        $this->assertContains('laravel-notifications', ServiceProvider::publishableGroups());
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(NotificationServiceProvider::class, 'laravel-notifications'));
    }

    public function testNotificationViewsAreNotPublishedWhenNotRunningInConsole(): void
    {
        $this->bootProvider(NotificationServiceProvider::class, false);

        $this->assertNotContains('laravel-notifications', ServiceProvider::publishableGroups());
    }

    public function testErrorViewsArePublishedWhenRunningInConsole(): void
    {
        $this->bootProvider(FoundationServiceProvider::class);

        $this->assertContains('laravel-errors', ServiceProvider::publishableGroups());
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(FoundationServiceProvider::class, 'laravel-errors'));
    }

    public function testErrorViewsAreNotPublishedWhenNotRunningInConsole(): void
    {
        $this->bootProvider(FoundationServiceProvider::class, false);

        $this->assertNotContains('laravel-errors', ServiceProvider::publishableGroups());
    }

    public function testParallelTestingIsBootedWhenRunningInConsole(): void
    {
        $application = $this->bootProvider(ParallelTestingServiceProvider::class);

        $this->assertTrue($application->bound(ParallelTesting::class));

        $callbacks = (new ReflectionProperty(ParallelTesting::class, 'setUpTestCaseCallbacks'))
            ->getValue($application->make(ParallelTesting::class));

        $this->assertNotEmpty($callbacks);
    }

    public function testParallelTestingIsNotRegisteredWhenNotRunningInConsole(): void
    {
        $application = $this->bootProvider(ParallelTestingServiceProvider::class, false);

        $this->assertFalse($application->bound(ParallelTesting::class));
    }

    protected function bootProvider(string $provider, bool $runningInConsole = true): Application
    {
        $application = new Application;
        $application->instance('config', new Config(['app' => ['debug' => false]]));
        $application->instance('files', new Filesystem);

        (function () use ($runningInConsole): void {
            $this->isRunningInConsole = $runningInConsole;
        })->call($application);

        Facade::setFacadeApplication($application);

        $application->register($provider);
        $application->boot();

        return $application;
    }
}
