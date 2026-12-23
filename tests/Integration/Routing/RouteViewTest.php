<?php

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Orchestra\Testbench\TestCase;

use function dirname;

final class RouteViewTest extends TestCase
{
    public function testRouteView(): void
    {
        Route::view('route', 'view', ['foo' => 'bar']);

        View::addLocation(dirname(__DIR__, 2).'/Routing/Fixtures');

        $this->assertStringContainsString('Test bar', $this->get('/route')->getContent());
        $this->assertSame(200, $this->get('/route')->status());
    }

    public function testRouteViewWithParams(): void
    {
        Route::view('route/{param}/{param2?}', 'view', ['foo' => 'bar']);

        View::addLocation(dirname(__DIR__, 2).'/Routing/Fixtures');

        $this->assertStringContainsString('Test bar', $this->get('/route/value1/value2')->getContent());
        $this->assertStringContainsString('Test bar', $this->get('/route/value1')->getContent());

        tap($this->get('/route/value1/value2'), function ($response): void {
            $this->assertSame('value1', $response->viewData('param'));
            $this->assertSame('value1', $response->baseRequest->route('param'));
            $this->assertSame('value2', $response->baseRequest->route('param2'));
        });

        tap($this->get('/route/value1/value2'), function ($response): void {
            $this->assertSame('value2', $response->viewData('param2'));
            $this->assertSame('value1', $response->baseRequest->route('param'));
            $this->assertSame('value2', $response->baseRequest->route('param2'));
        });
    }

    public function testRouteViewWithStatus(): void
    {
        Route::view('route', 'view', ['foo' => 'bar'], 418);

        View::addLocation(dirname(__DIR__, 2).'/Routing/Fixtures');

        $this->assertSame(418, $this->get('/route')->status());
    }

    public function testRouteViewWithHeaders(): void
    {
        Route::view('route', 'view', ['foo' => 'bar'], 418, ['Framework' => 'Laravel']);

        View::addLocation(dirname(__DIR__, 2).'/Routing/Fixtures');

        $this->assertSame('Laravel', $this->get('/route')->headers->get('Framework'));
    }

    public function testRouteViewOverloadingStatusWithHeaders(): void
    {
        Route::view('route', 'view', ['foo' => 'bar'], ['Framework' => 'Laravel']);

        View::addLocation(dirname(__DIR__, 2).'/Routing/Fixtures');

        $this->assertSame('Laravel', $this->get('/route')->headers->get('Framework'));
    }
}
