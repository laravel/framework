<?php

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class FallbackRouteTest extends TestCase
{
    public function testBasicFallback(): void
    {
        Route::fallback(function () {
            return response('fallback', 404);
        });

        Route::get('one', function (): string {
            return 'one';
        });

        $this->assertStringContainsString('one', $this->get('/one')->getContent());
        $this->assertStringContainsString('fallback', $this->get('/non-existing')->getContent());
        $this->assertEquals(404, $this->get('/non-existing')->getStatusCode());
    }

    public function testFallbackWithPrefix(): void
    {
        Route::group(['prefix' => 'prefix'], function (): void {
            Route::fallback(function () {
                return response('fallback', 404);
            });

            Route::get('one', function (): string {
                return 'one';
            });
        });

        $this->assertStringContainsString('one', $this->get('/prefix/one')->getContent());
        $this->assertStringContainsString('fallback', $this->get('/prefix/non-existing')->getContent());
        $this->assertStringContainsString('fallback', $this->get('/prefix/non-existing/with/multiple/segments')->getContent());
        $this->assertStringContainsString('Not Found', $this->get('/non-existing')->getContent());
    }

    public function testFallbackWithWildcards(): void
    {
        Route::fallback(function () {
            return response('fallback', 404);
        });

        Route::get('one', function (): string {
            return 'one';
        });

        Route::get('{any}', function (): string {
            return 'wildcard';
        })->where('any', '.*');

        $this->assertStringContainsString('one', $this->get('/one')->getContent());

        tap($this->get('/non-existing'), function ($response): void {
            $this->assertStringContainsString('wildcard', $response->getContent());
            $this->assertEquals(200, $response->getStatusCode());

            $this->assertSame('non-existing', $response->baseRequest->route('any'));
        });
    }

    public function testNoRoutes(): void
    {
        Route::fallback(function () {
            return response('fallback', 404);
        });

        $this->assertStringContainsString('fallback', $this->get('/non-existing')->getContent());
        $this->assertEquals(404, $this->get('/non-existing')->getStatusCode());
    }

    public function testRespondWithNamedFallbackRoute(): void
    {
        Route::fallback(function () {
            return response('fallback', 404);
        })->name('testFallbackRoute');

        Route::get('one', function () {
            return Route::respondWithRoute('testFallbackRoute');
        });

        $this->assertStringContainsString('fallback', $this->get('/non-existing')->getContent());
        $this->assertStringContainsString('fallback', $this->get('/one')->getContent());
    }

    public function testNoFallbacks(): void
    {
        Route::get('one', function (): string {
            return 'one';
        });

        $this->assertStringContainsString('one', $this->get('/one')->getContent());
        $this->assertEquals(200, $this->get('/one')->getStatusCode());
    }
}
