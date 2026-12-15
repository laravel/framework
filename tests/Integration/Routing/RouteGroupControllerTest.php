<?php

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class RouteGroupControllerTest extends TestCase
{
    public function testGroupControllerMethodIsUsed()
    {
        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', 'show');
        });

        $this->get('report')->assertOk()->assertSee('controller show');
    }

    #[DataProvider('methodsNamedAfterGlobalAliases')]
    public function testGroupControllerMethodNamedAfterALoadedGlobalAliasIsUsed(string $alias, string $method)
    {
        $this->assertTrue(class_exists($alias));
        $this->assertTrue(class_exists($method));

        Route::controller(RouteGroupControllerTestController::class)->group(function () use ($method): void {
            Route::get('report', $method);
        });

        $this->get('report')->assertOk()->assertSee("controller {$method}");
    }

    public static function methodsNamedAfterGlobalAliases(): array
    {
        return [
            'view' => ['View', 'view'],
            'request' => ['Request', 'request'],
        ];
    }

    public function testInvokableControllerWithFullyQualifiedNameCanBeUsedInGroup()
    {
        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', RouteGroupControllerTestInvokableController::class);
        });

        $this->get('report')->assertOk()->assertSee('invokable controller');
    }

    public function testInvokableControllerInTheGlobalNamespaceCanBeUsedInGroup()
    {
        if (! class_exists('RouteGroupControllerTestGlobalInvokableController')) {
            class_alias(RouteGroupControllerTestInvokableController::class, 'RouteGroupControllerTestGlobalInvokableController');
        }

        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', 'RouteGroupControllerTestGlobalInvokableController');
        });

        $this->get('report')->assertOk()->assertSee('invokable controller');
    }

    public function testControllerAndMethodStringOverridesGroupController()
    {
        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', RouteGroupControllerTestInvokableController::class.'@other');
        });

        $this->get('report')->assertOk()->assertSee('other controller method');
    }
}

class RouteGroupControllerTestController
{
    public function show()
    {
        return 'controller show';
    }

    public function view()
    {
        return 'controller view';
    }

    public function request()
    {
        return 'controller request';
    }
}

class RouteGroupControllerTestInvokableController
{
    public function __invoke()
    {
        return 'invokable controller';
    }

    public function other()
    {
        return 'other controller method';
    }
}
