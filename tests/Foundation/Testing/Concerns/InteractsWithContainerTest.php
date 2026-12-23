<?php

namespace Illuminate\Tests\Foundation\Testing\Concerns;

use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Mix;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;
use JMac\Testing\Double;
use JMac\Testing\DoubleInterface;
use JMac\Testing\Integrations\PHPUnit\PHPUnitUnexpectedCallException;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\AssertionFailedError;
use stdClass;

final class InteractsWithContainerTest extends TestCase
{
    protected function tearDown(): void
    {
        Facade::useMockery();

        parent::tearDown();
    }

    public function testWithoutViteBindsEmptyHandlerAndReturnsInstance(): void
    {
        $instance = $this->withoutVite();

        $this->assertSame('', app(Vite::class)(['resources/js/app.js'])->toHtml());
        $this->assertSame($this, $instance);
    }

    public function testWithoutViteHandlesReactRefresh(): void
    {
        $instance = $this->withoutVite();

        $this->assertSame('', app(Vite::class)->reactRefresh());
        $this->assertSame($this, $instance);
    }

    public function testWithoutViteHandlesAsset(): void
    {
        $instance = $this->withoutVite();

        $this->assertSame('', app(Vite::class)->asset('path/to/asset.png'));
        $this->assertSame($this, $instance);
    }

    public function testWithViteRestoresOriginalHandlerAndReturnsInstance(): void
    {
        $handler = new stdClass;
        $this->app->instance(Vite::class, $handler);

        $this->withoutVite();
        $instance = $this->withVite();

        $this->assertSame($handler, resolve(Vite::class));
        $this->assertSame($this, $instance);
    }

    public function testWithoutViteReturnsEmptyArrayForPreloadedAssets(): void
    {
        $instance = $this->withoutVite();

        $this->assertSame([], app(Vite::class)->preloadedAssets());
        $this->assertSame($this, $instance);
    }

    public function testWithoutMixBindsEmptyHandlerAndReturnsInstance(): void
    {
        $instance = $this->withoutMix();

        $this->assertSame('', (string) mix('path/to/asset.png'));
        $this->assertSame($this, $instance);
    }

    public function testWithMixRestoresOriginalHandlerAndReturnsInstance(): void
    {
        $handler = new stdClass;
        $this->app->instance(Mix::class, $handler);

        $this->withoutMix();
        $instance = $this->withMix();

        $this->assertSame($handler, resolve(Mix::class));
        $this->assertSame($this, $instance);
    }

    public function testWithoutDefer(): void
    {
        $called = [];
        defer(function () use (&$called): void {
            $called[] = 1;
        });
        $this->assertSame([], $called);

        $instance = $this->withoutDefer();
        defer(function () use (&$called): void {
            $called[] = 2;
        });
        $this->assertSame([2], $called);
        $this->assertSame($this, $instance);

        $this->withDefer();
        $this->assertSame([2], $called);
        $this->app[DeferredCallbackCollection::class]->invoke();
        $this->assertSame([2, 1], $called);
    }

    public function testForgetMock(): void
    {
        $this->app->instance(InstanceStub::class, new class extends InstanceStub
        {
            public function execute(): string
            {
                return 'bar';
            }
        });

        $this->assertSame('bar', $this->app->make(InstanceStub::class)->execute());

        $this->forgetMock(InstanceStub::class);
        $this->assertSame('foo', $this->app->make(InstanceStub::class)->execute());
    }

    public function testMockWithDouble(): void
    {
        Facade::useDouble();

        $double = $this->mock(InstanceStub::class);
        $double->expects('execute')->returns('bar');

        $this->assertInstanceOf(DoubleInterface::class, $double);
        $this->assertSame($double, $this->app->make(InstanceStub::class));
        $this->assertSame('bar', $this->app->make(InstanceStub::class)->execute());

        $this->expectException(PHPUnitUnexpectedCallException::class);

        $this->app->make(InstanceStub::class)->other();
    }

    public function testMockCallbackWithDouble(): void
    {
        Facade::useDouble();

        $double = $this->mock(InstanceStub::class, function ($mock) {
            $mock->expects('execute')->returns('bar');
        });

        $this->assertSame('bar', $double->execute());
    }

    public function testPartialMockWithDouble(): void
    {
        Facade::useDouble();

        $this->partialMock(InstanceStub::class)->allows('other')->returns('baz');

        $this->assertSame('foo', $this->app->make(InstanceStub::class)->execute());
        $this->assertSame('baz', $this->app->make(InstanceStub::class)->other());
    }

    public function testSpyWithDouble(): void
    {
        Facade::useDouble();

        $spy = $this->spy(InstanceStub::class);

        $this->assertInstanceOf(DoubleInterface::class, $spy);
        $this->assertSame('', $this->app->make(InstanceStub::class)->execute());

        $spy->received('execute');
    }

    public function testFacadeUsesMockWithDouble(): void
    {
        Facade::useDouble();

        $double = $this->mock(ResponseFactory::class);
        Response::shouldReceive('noContent')->returns($response = new HttpResponse);

        $this->assertSame($double, Response::getFacadeRoot());
        $this->assertSame($response, Response::noContent());
    }

    public function testFacadeUsesSpyWithDouble(): void
    {
        Facade::useDouble();

        $this->spy(ResponseFactory::class);

        Response::shouldNotHaveReceived('noContent');

        Response::noContent();

        $this->expectException(AssertionFailedError::class);

        Response::shouldNotHaveReceived('noContent');
    }

    public function testMockWithReservedMethodNamesWithDouble(): void
    {
        Facade::useDouble();

        $double = $this->mock(GateContract::class);
        $double->expects('allows')->with('a')->returns(true);

        $this->assertTrue(Gate::allows('a'));
        $double->received('allows')->with('a');
    }

    public function testMockCallbackWithReservedMethodNamesWithDouble(): void
    {
        Facade::useDouble();

        $this->mock(GateContract::class, function ($mock) {
            $mock->expects('allows')->with('a')->returns(true);
        });

        $this->assertTrue(Gate::allows('a'));
    }

    public function testFacadeExpectsWithReservedMethodNamesWithDouble(): void
    {
        Facade::useDouble();

        Gate::expects('allows')->with('a')->returns(true);

        $this->assertTrue(Gate::allows('a'));
        Gate::shouldHaveReceived('allows', ['a']);
    }

    public function testFacadeSpyWithReservedMethodNamesWithDouble(): void
    {
        Facade::useDouble();

        $spy = Gate::spy();

        $this->assertNull(Gate::allows('a'));
        $this->assertSame($spy, Gate::spy());
        Gate::shouldHaveReceived('allows', ['a']);
        Gate::shouldNotHaveReceived('denies');
    }

    public function testFacadePartialMockWithReservedMethodNamesWithDouble(): void
    {
        Facade::useDouble();

        Gate::partialMock()->allows('allows')->with('a')->returns(true);

        $this->assertTrue(Gate::allows('a'));
        $this->assertSame([], Gate::policies());
    }

    public function testFacadeUsesSwappedDouble(): void
    {
        Facade::useDouble();

        Response::swap($double = Double::for(ResponseFactory::class));
        Response::shouldReceive('noContent')->returns($response = new HttpResponse);

        $this->assertSame($response, $double->noContent());
        Response::shouldHaveReceived('noContent');
    }
}

class InstanceStub
{
    public function execute(): string
    {
        return 'foo';
    }

    public function other()
    {
        return 'other';
    }
}
