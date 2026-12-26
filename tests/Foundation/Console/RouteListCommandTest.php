<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Console\Application;
use Illuminate\Foundation\Console\RouteListCommand;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RouteListCommandTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(
            $laravel = new \Illuminate\Foundation\Application(__DIR__),
            new \Illuminate\Events\Dispatcher($laravel),
            'testing',
        );

        $router = new Router(new \Illuminate\Events\Dispatcher($laravel));

        $kernel = new class($laravel, $router) extends Kernel
        {
            protected $middlewareGroups = [
                'web' => ['Middleware 1', 'Middleware 2', 'Middleware 5'],
                'auth' => ['Middleware 3', 'Middleware 4'],
            ];

            protected $middlewarePriority = [
                'Middleware 1',
                'Middleware 4',
                'Middleware 2',
                'Middleware 3',
            ];
        };

        $kernel->prependToMiddlewarePriority('Middleware 5');

        $laravel->instance(Kernel::class, $kernel);

        $router->get('/example', function (): string {
            return 'Hello World';
        })->middleware('exampleMiddleware');

        $router->get('/sub-example', function (): string {
            return 'Hello World';
        })->domain('sub')
            ->middleware('exampleMiddleware');

        $router->get('/example-group', function (): string {
            return 'Hello Group';
        })->middleware(['web', 'auth']);

        $laravel->instance(Router::class, $router);
        $command = new RouteListCommand;
        $command->setLaravel($laravel);

        $this->app->addCommands([$command]);
    }

    public function testNoMiddlewareIfNotVerbose(): void
    {
        $this->app->call('route:list');
        $output = $this->app->output();

        $this->assertStringNotContainsString('exampleMiddleware', $output);
    }

    public function testSortRouteListAsc(): void
    {
        $this->app->call('route:list', ['--json' => true, '--sort' => 'domain,uri']);
        $output = $this->app->output();

        $routes = json_decode($output, true);

        $this->assertCount(3, $routes);
        $this->assertSame('example', $routes[0]['uri']);
        $this->assertSame('example-group', $routes[1]['uri']);
        $this->assertSame('sub-example', $routes[2]['uri']);

        foreach ($routes as $route) {
            $this->assertArrayHasKey('path', $route);
            $this->assertStringContainsString('RouteListCommandTest.php:', $route['path']);
        }
    }

    public function testSortRouteListDesc(): void
    {
        $this->app->call('route:list', ['--json' => true, '--sort' => 'domain,uri', '--reverse' => true]);
        $output = $this->app->output();

        $routes = json_decode($output, true);

        $this->assertCount(3, $routes);
        $this->assertSame('sub-example', $routes[0]['uri']);
        $this->assertSame('example-group', $routes[1]['uri']);
        $this->assertSame('example', $routes[2]['uri']);

        foreach ($routes as $route) {
            $this->assertArrayHasKey('path', $route);
            $this->assertStringContainsString('RouteListCommandTest.php:', $route['path']);
        }
    }

    public function testSortRouteListDefault(): void
    {
        $this->app->call('route:list', ['--json' => true]);
        $output = $this->app->output();

        $routes = json_decode($output, true);

        $this->assertCount(3, $routes);
        $this->assertSame('example', $routes[0]['uri']);
        $this->assertSame('example-group', $routes[1]['uri']);
        $this->assertSame('sub-example', $routes[2]['uri']);

        foreach ($routes as $route) {
            $this->assertArrayHasKey('path', $route);
            $this->assertStringContainsString('RouteListCommandTest.php:', $route['path']);
        }
    }

    public function testSortRouteListPrecedence(): void
    {
        $this->app->call('route:list', ['--json' => true, '--sort' => 'definition']);
        $output = $this->app->output();

        $routes = json_decode($output, true);

        $this->assertCount(3, $routes);
        $this->assertSame('example', $routes[0]['uri']);
        $this->assertSame('sub-example', $routes[1]['uri']);
        $this->assertSame('example-group', $routes[2]['uri']);

        foreach ($routes as $route) {
            $this->assertArrayHasKey('path', $route);
            $this->assertStringContainsString('RouteListCommandTest.php:', $route['path']);
        }
    }

    public function testMiddlewareGroupsAssignmentInCli(): void
    {
        $this->app->call('route:list', ['-v' => true]);
        $output = $this->app->output();

        $this->assertStringContainsString('exampleMiddleware', $output);
        $this->assertStringContainsString('web', $output);
        $this->assertStringContainsString('auth', $output);

        $this->assertStringNotContainsString('Middleware 1', $output);
        $this->assertStringNotContainsString('Middleware 2', $output);
        $this->assertStringNotContainsString('Middleware 3', $output);
        $this->assertStringNotContainsString('Middleware 4', $output);
        $this->assertStringNotContainsString('Middleware 5', $output);
    }

    public function testMiddlewareGroupsExpandInCliIfVeryVerbose(): void
    {
        $this->app->call('route:list', ['-vv' => true]);
        $output = $this->app->output();

        $this->assertStringContainsString('exampleMiddleware', $output);
        $this->assertStringContainsString('Middleware 1', $output);
        $this->assertStringContainsString('Middleware 2', $output);
        $this->assertStringContainsString('Middleware 3', $output);
        $this->assertStringContainsString('Middleware 4', $output);
        $this->assertStringContainsString('Middleware 5', $output);

        $this->assertStringNotContainsString('web', $output);
        $this->assertStringNotContainsString('auth', $output);
    }

    public function testMiddlewareGroupsAssignmentInJson(): void
    {
        $this->app->call('route:list', ['--json' => true, '-v' => true]);
        $output = $this->app->output();

        $this->assertStringContainsString('exampleMiddleware', $output);
        $this->assertStringContainsString('web', $output);
        $this->assertStringContainsString('auth', $output);

        $this->assertStringNotContainsString('Middleware 1', $output);
        $this->assertStringNotContainsString('Middleware 2', $output);
        $this->assertStringNotContainsString('Middleware 3', $output);
        $this->assertStringNotContainsString('Middleware 4', $output);
        $this->assertStringNotContainsString('Middleware 5', $output);
    }

    public function testMiddlewareGroupsExpandInJsonIfVeryVerbose(): void
    {
        $this->app->call('route:list', ['--json' => true, '-vv' => true]);
        $output = $this->app->output();

        $this->assertStringContainsString('exampleMiddleware', $output);
        $this->assertStringContainsString('Middleware 1', $output);
        $this->assertStringContainsString('Middleware 2', $output);
        $this->assertStringContainsString('Middleware 3', $output);
        $this->assertStringContainsString('Middleware 4', $output);
        $this->assertStringContainsString('Middleware 5', $output);

        $this->assertStringNotContainsString('web', $output);
        $this->assertStringNotContainsString('auth', $output);
    }

    public function testMiddlewareGroupsExpandCorrectlySortedIfVeryVerbose(): void
    {
        $this->app->call('route:list', ['--json' => true, '-vv' => true]);
        $output = $this->app->output();

        $routes = json_decode($output, true);

        $this->assertCount(3, $routes);
        $this->assertSame('example', $routes[0]['uri']);
        $this->assertEquals(['exampleMiddleware'], $routes[0]['middleware']);
        $this->assertSame('example-group', $routes[1]['uri']);
        $this->assertEquals(['Middleware 5', 'Middleware 1', 'Middleware 4', 'Middleware 2', 'Middleware 3'], $routes[1]['middleware']);
        $this->assertSame('sub-example', $routes[2]['uri']);
        $this->assertEquals(['exampleMiddleware'], $routes[2]['middleware']);
    }

    public function testFilterByMiddleware(): void
    {
        $this->app->call('route:list', ['--json' => true, '-v' => true, '--middleware' => 'auth']);
        $output = $this->app->output();

        $routes = json_decode($output, true);

        $this->assertCount(1, $routes);
        $this->assertSame('example-group', $routes[0]['uri']);
        $this->assertEquals(['web', 'auth'], $routes[0]['middleware']);
        $this->assertStringContainsString('RouteListCommandTest.php:', $routes[0]['path']);
    }

    public function testJsonOutputIsEmptyArrayWhenNoRoutesMatch(): void
    {
        $this->app->call('route:list', ['--json' => true, '--path' => 'missing']);

        $this->assertSame('[]', trim($this->app->output()));
    }

    public function testJsonOutputIsEmptyArrayWhenApplicationHasNoRoutes(): void
    {
        $laravel = new \Illuminate\Foundation\Application(__DIR__);
        $router = new Router(new \Illuminate\Events\Dispatcher($laravel));

        $laravel->instance(Kernel::class, new Kernel($laravel, $router));

        $laravel->instance(Router::class, $router);
        $command = new RouteListCommand;
        $command->setLaravel($laravel);

        $app = new Application(
            $laravel,
            new \Illuminate\Events\Dispatcher($laravel),
            'testing',
        );
        $app->addCommands([$command]);
        $app->call('route:list', ['--json' => true]);

        $this->assertSame('[]', trim($app->output()));
    }

    public function testClosureRouteShowsPathInCli(): void
    {
        RouteListCommand::resolveTerminalWidthUsing(fn (): int => 200);

        $this->app->call('route:list');
        $output = $this->app->output();

        $this->assertStringContainsString('RouteListCommandTest.php:', $output);

        RouteListCommand::resolveTerminalWidthUsing(null);
    }

    public function testRouteListAlignsRoutesWithMultibyteUris(): void
    {
        $laravel = new \Illuminate\Foundation\Application(__DIR__);
        $router = new Router(new \Illuminate\Events\Dispatcher($laravel));

        $kernel = new class($laravel, $router) extends Kernel
        {
            protected $middlewareGroups = [];
        };

        $laravel->instance(Kernel::class, $kernel);

        $router->get('/contact', fn (): string => 'Contact')->name('contact.en');
        $router->get('/お問い合わせ', fn (): string => 'Contact')->name('contact.ja');

        $laravel->instance(Router::class, $router);
        $command = new RouteListCommand;
        $command->setLaravel($laravel);

        $app = new Application(
            $laravel,
            new \Illuminate\Events\Dispatcher($laravel),
            'testing',
        );
        $app->addCommands([$command]);

        RouteListCommand::resolveTerminalWidthUsing(fn (): int => 80);

        $app->call('route:list');
        $lines = explode("\n", $app->output());

        RouteListCommand::resolveTerminalWidthUsing(null);

        $asciiLine = array_values(array_filter($lines, fn (string $line): bool => str_contains($line, 'contact.en')))[0];
        $multibyteLine = array_values(array_filter($lines, fn (string $line): bool => str_contains($line, 'contact.ja')))[0];

        $this->assertSame(mb_strwidth($asciiLine), mb_strwidth($multibyteLine));
    }

    public function testControllerRoutePathIsNull(): void
    {
        $laravel = new \Illuminate\Foundation\Application(__DIR__);
        $router = new Router(new \Illuminate\Events\Dispatcher($laravel));

        $kernel = new class($laravel, $router) extends Kernel
        {
            protected $middlewareGroups = [];
        };

        $laravel->instance(Kernel::class, $kernel);

        $router->get('/controller-route', [RouteListCommandTestController::class, 'index']);

        $laravel->instance(Router::class, $router);
        $command = new RouteListCommand;
        $command->setLaravel($laravel);

        $app = new Application(
            $laravel,
            new \Illuminate\Events\Dispatcher($laravel),
            'testing',
        );
        $app->addCommands([$command]);
        $app->call('route:list', ['--json' => true]);
        $output = $app->output();

        $routes = json_decode($output, true);

        $this->assertCount(1, $routes);
        $this->assertNull($routes[0]['path']);
    }
}

class RouteListCommandTestController
{
    public function index(): string
    {
        return 'Hello World';
    }
}
