<?php

namespace Illuminate\Tests\Integration\Routing;

use Orchestra\Testbench\TestCase;

class RouteCachingTest extends TestCase
{
    public function testWildcardCatchAllRoutes()
    {
        $this->routes(dirname(__DIR__, 2).'/Routing/Fixtures/wildcard_catch_all_routes.php');

        $this->get('/foo')->assertSee('Regular route');
        $this->get('/bar')->assertSee('Wildcard route');
    }

    public function testRedirectRoutes()
    {
        $this->routes(dirname(__DIR__, 2).'/Routing/Fixtures/redirect_routes.php');

        $this->post('/foo/1')->assertRedirect('/foo/1/bar');
        $this->get('/foo/1/bar')->assertSee('Redirect response');
        $this->get('/foo/1')->assertRedirect('/foo/1/bar');
    }

    public function testQueryRoutes()
    {
        $this->routes(dirname(__DIR__, 2).'/Routing/Fixtures/query_routes.php');

        $this->call('QUERY', '/search?term=laravel', ['filter' => 'framework'])->assertExactJson([
            'method' => 'QUERY',
            'term' => 'laravel',
            'filter' => 'framework',
        ]);
    }

    public function testRouteMiddlewareReplacementsSurviveCaching()
    {
        $this->defineCacheRoutes(<<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;
            use Illuminate\Tests\Integration\Routing\CachedRouteReplacementMiddleware;

            Route::middleware(CachedRouteReplacementMiddleware::class)->group(function () {
                Route::get('/billing', fn () => 'fallback')
                    ->replaceMiddleware(CachedRouteReplacementMiddleware::class, CachedRouteReplacementMiddleware::class.':billing');
            });
            PHP);

        $this->get('/billing')->assertOk()->assertContent('billing');
    }

    protected function routes(string $file): void
    {
        $this->defineCacheRoutes(file_get_contents($file));
    }
}

class CachedRouteReplacementMiddleware
{
    public function handle($request, $next, $role = 'default')
    {
        return response($role);
    }
}
