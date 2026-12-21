<?php

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RouteGroupControllerTest extends TestCase
{
    public function testGroupControllerMethodIsUsed(): void
    {
        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', 'show');
        });

        $this->get('report')->assertOk()->assertSee('controller show');
    }

    #[DataProvider('methodsNamedAfterGlobalAliases')]
    public function testGroupControllerMethodNamedAfterALoadedGlobalAliasIsUsed(string $alias, string $method): void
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

    public function testInvokableControllerWithFullyQualifiedNameCanBeUsedInGroup(): void
    {
        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', RouteGroupControllerTestInvokableController::class);
        });

        $this->get('report')->assertOk()->assertSee('invokable controller');
    }

    public function testInvokableControllerInTheGlobalNamespaceCanBeUsedInGroup(): void
    {
        if (! class_exists('RouteGroupControllerTestGlobalInvokableController')) {
            class_alias(RouteGroupControllerTestInvokableController::class, 'RouteGroupControllerTestGlobalInvokableController');
        }

        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', 'RouteGroupControllerTestGlobalInvokableController');
        });

        $this->get('report')->assertOk()->assertSee('invokable controller');
    }

    public function testControllerAndMethodStringOverridesGroupController(): void
    {
        Route::controller(RouteGroupControllerTestController::class)->group(function (): void {
            Route::get('report', RouteGroupControllerTestInvokableController::class.'@other');
        });

        $this->get('report')->assertOk()->assertSee('other controller method');
    }
}

class RouteGroupControllerTestController
{
    public function show(): string
    {
        return 'controller show';
    }

    public function view(): string
    {
        return 'controller view';
    }

    public function request(): string
    {
        return 'controller request';
    }
}

class RouteGroupControllerTestInvokableController
{
    public function __invoke(): string
    {
        return 'invokable controller';
    }

    public function other(): string
    {
        return 'other controller method';
    }
}
