<?php

namespace Illuminate\Tests\Integration\Foundation\Console;

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Console\RouteCacheCommand;
use Illuminate\Routing\Controller;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Tests\Integration\Generators\TestCase;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use Orchestra\Testbench\Concerns\InteractsWithPublishedFiles;

final class RouteCacheCommandTest extends TestCase
{
    use InteractsWithPublishedFiles;
    use VerifiesDoubles;

    protected $files = [
        'bootstrap/cache/routes-v7.php',
    ];

    public function testItRestoresTheFacadeApplicationAfterBootingAFreshApplication(): void
    {
        $this->artisan('route:cache')->assertSuccessful();

        $this->assertSame($this->app, Facade::getFacadeApplication());
    }

    public function testItRestoresTheContainerInstanceAfterBootingAFreshApplication(): void
    {
        $this->artisan('route:cache')->assertSuccessful();

        $this->assertSame($this->app, Container::getInstance());
    }

    public function testItLeavesTheFacadeRootsPointingAtTheCurrentApplication(): void
    {
        $this->artisan('route:cache')->assertSuccessful();

        $this->assertSame($this->app['router'], Route::getFacadeRoot());
    }

    public function testRoutesRemainAnalyzableAfterCaching(): void
    {
        Route::get('/posts', [RouteCacheCommandTestController::class, 'index']);

        $this->artisan('route:cache')->assertSuccessful();

        $route = collect(Route::getRoutes())->first(fn ($route): bool => $route->uri() === 'posts');

        $this->assertNotNull($route, 'The registered route is no longer reachable through the route facade.');
        $this->assertInstanceOf(RouteCacheCommandTestController::class, $route->getController());
    }

    public function testRoutesAreCachedAtomically(): void
    {
        $files = Double::for(Filesystem::class)->passthru(new Filesystem);

        $this->app->instance('files', $files);

        $this->app->instance(RouteCacheCommand::class, new class extends RouteCacheCommand
        {
            protected function getFreshApplicationRoutes()
            {
                return tap(new RouteCollection, function ($routes): void {
                    $routes->add(new RoutingRoute('GET', 'posts', [RouteCacheCommandTestController::class, 'index']));
                });
            }
        });

        $this->artisan('route:cache')
            ->assertSuccessful()
            ->expectsOutputToContain('Routes cached successfully');

        $this->assertFileExists($this->app->getCachedRoutesPath());

        $files->received('replace')->times(1)->with($this->app->getCachedRoutesPath(), Argument::type('string'));
        $files->received('put')->never();
    }

    public function testCommandsExtendingRouteCacheCommandCanStillBuildTheCacheFile(): void
    {
        $this->app->instance(RouteCacheCommand::class, new class extends RouteCacheCommand
        {
            protected function buildRouteCacheFile(RouteCollection $routes)
            {
                return parent::buildRouteCacheFile($routes);
            }
        });

        $this->artisan('route:cache')->assertSuccessful();
    }

    public function testCompiledRoutesCanBeCached(): void
    {
        $this->app->instance(RouteCacheCommand::class, new class extends RouteCacheCommand
        {
            protected function getFreshApplicationRoutes()
            {
                return tap(new RouteCollection, function ($routes): void {
                    $routes->add(new RoutingRoute('GET', 'posts', [RouteCacheCommandTestController::class, 'index']));
                })->toCompiledRouteCollection($this->laravel['router'], $this->laravel);
            }
        });

        $this->artisan('route:cache')->assertSuccessful();

        $this->assertStringContainsString('posts', file_get_contents($this->app->getCachedRoutesPath()));
    }
}

class RouteCacheCommandTestController extends Controller
{
    public function index(): string
    {
        return 'ok';
    }
}
