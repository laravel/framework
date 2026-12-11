<?php

declare(strict_types=1);

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Support\Facades\Route;
use Illuminate\Tests\Routing\Fixtures\RouteNameEnum;
use Orchestra\Testbench\TestCase;

class SimpleRouteTest extends TestCase
{
    public function testSimpleRouteThroughTheFramework()
    {
        Route::get('/', function (): string {
            return 'Hello World';
        });

        $response = $this->get('/');

        $this->assertSame('Hello World', $response->content());

        $response = $this->get('/?foo=bar');

        $this->assertSame('Hello World', $response->content());

        $this->assertSame('bar', $response->baseRequest->query('foo'));
    }

    public function testSimpleRouteWitStringBackedEnumRouteNameThroughTheFramework()
    {
        Route::get('/', function (): string {
            return 'Hello World';
        })->name(RouteNameEnum::UserIndex);

        $response = $this->get(\route(RouteNameEnum::UserIndex, ['foo' => 'bar']));

        $this->assertSame('Hello World', $response->content());

        $this->assertSame('bar', $response->baseRequest->query('foo'));
    }
}
