<?php

namespace Illuminate\Tests\Integration\Routing;

use Orchestra\Testbench\TestCase;

use function dirname;

final class RouteCachingTest extends TestCase
{
    public function testWildcardCatchAllRoutes(): void
    {
        $this->routes(dirname(__DIR__, 2).'/Routing/Fixtures/wildcard_catch_all_routes.php');

        $this->get('/foo')->assertSee('Regular route');
        $this->get('/bar')->assertSee('Wildcard route');
    }

    public function testRedirectRoutes(): void
    {
        $this->routes(dirname(__DIR__, 2).'/Routing/Fixtures/redirect_routes.php');

        $this->post('/foo/1')->assertRedirect('/foo/1/bar');
        $this->get('/foo/1/bar')->assertSee('Redirect response');
        $this->get('/foo/1')->assertRedirect('/foo/1/bar');
    }

    public function testQueryRoutes(): void
    {
        $this->routes(dirname(__DIR__, 2).'/Routing/Fixtures/query_routes.php');

        $this->call('QUERY', '/search?term=laravel', ['filter' => 'framework'])->assertExactJson([
            'method' => 'QUERY',
            'term' => 'laravel',
            'filter' => 'framework',
        ]);
    }

    protected function routes(string $file): void
    {
        $this->defineCacheRoutes(file_get_contents($file));
    }
}
