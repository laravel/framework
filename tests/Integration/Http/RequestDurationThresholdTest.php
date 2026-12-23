<?php

namespace Illuminate\Tests\Integration\Http;

use Carbon\CarbonInterval;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class RequestDurationThresholdTest extends TestCase
{
    public function testItCanHandleExceedingRequestDuration(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $called = false;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(CarbonInterval::second(), function () use (&$called): void {
            $called = true;
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSecond()->addMillisecond());
        $kernel->terminate($request, $response);

        $this->assertTrue($called);
    }

    public function testItDoesntCallWhenExactlyThresholdDuration(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $called = false;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(CarbonInterval::second(), function () use (&$called): void {
            $called = true;
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSecond());
        $kernel->terminate($request, $response);

        $this->assertFalse($called);
    }

    public function testItProvidesRequestToHandler(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $url = null;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(CarbonInterval::second(), function ($startedAt, $request) use (&$url): void {
            $url = $request->url();
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSeconds(2));
        $kernel->terminate($request, $response);

        $this->assertSame('http://localhost/test-route', $url);
    }

    public function testUsesTheConfiguredDateTimezone(): void
    {
        Config::set('app.timezone', 'UTC');
        Route::get('test-route', fn (): string => 'ok');
        $kernel = $this->app[Kernel::class];
        $startedAt = null;
        $kernel->whenRequestLifecycleIsLongerThan(CarbonInterval::second(), function ($started) use (&$startedAt): void {
            $startedAt = $started;
        });

        Config::set('app.timezone', 'Australia/Melbourne');
        Carbon::setTestNow($now = Carbon::today());
        $kernel->handle($request = Request::create('http://localhost/test-route'));
        Carbon::setTestNow($now->addMinute());
        $kernel->terminate($request, new Response);

        $this->assertSame('Australia/Melbourne', $startedAt->timezone->getName());
    }

    public function testItCanExceedThresholdWhenSpecifyingDurationAsMilliseconds(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $called = false;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(1000, function () use (&$called): void {
            $called = true;
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSecond()->addMillisecond());
        $kernel->terminate($request, $response);

        $this->assertTrue($called);
    }

    public function testItCanStayUnderThresholdWhenSpecifyingDurationAsMilliseconds(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $called = false;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(1000, function () use (&$called): void {
            $called = true;
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSecond());
        $kernel->terminate($request, $response);

        $this->assertFalse($called);
    }

    public function testItCanExceedThresholdWhenSpecifyingDurationAsDateTime(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $called = false;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(Carbon::now()->addSecond(), function () use (&$called): void {
            $called = true;
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSecond()->addMillisecond());
        $kernel->terminate($request, $response);

        $this->assertTrue($called);
    }

    public function testItCanStayUnderThresholdWhenSpecifyingDurationAsDateTime(): void
    {
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();
        $called = false;
        $kernel = $this->app[Kernel::class];
        $kernel->whenRequestLifecycleIsLongerThan(Carbon::now()->addSecond(), function () use (&$called): void {
            $called = true;
        });

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);

        Carbon::setTestNow($now->addSecond());
        $kernel->terminate($request, $response);

        $this->assertFalse($called);
    }

    public function testItClearsStartTimeAfterHandlingRequest(): void
    {
        $kernel = $this->app[Kernel::class];
        Route::get('test-route', fn (): string => 'ok');
        $request = Request::create('http://localhost/test-route');
        $response = new Response();

        Carbon::setTestNow($now = Carbon::now());
        $kernel->handle($request);
        $this->assertTrue($now->eq($kernel->requestStartedAt()));

        $kernel->terminate($request, $response);
        $this->assertNull($kernel->requestStartedAt());
    }

    public function testItHandlesCallingTerminateWithoutHandle(): void
    {
        $this->app[Kernel::class]->terminate(Request::create('http://localhost/test-route'), new Response);

        // this is a placeholder just to show that the above did not throw an exception.
        $this->assertTrue(true);
    }
}
