<?php

namespace Illuminate\Support\Facades;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Collection;
use Illuminate\Support\Js;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\Fake;
use Illuminate\Support\Uri;
use JMac\Testing\Double;
use JMac\Testing\DoubleInterface;
use Mockery;
use Mockery\LegacyMockInterface;
use RuntimeException;

use function func_get_args;
use function is_null;

abstract class Facade
{
    /**
     * The application instance being facaded.
     *
     * @var \Illuminate\Contracts\Foundation\Application|null
     */
    protected static $app;

    /**
     * The resolved object instances.
     *
     * @var array
     */
    protected static $resolvedInstance;

    /**
     * The doubles created for the facades.
     *
     * @var array<string, \JMac\Testing\DoubleInterface>
     */
    protected static $doubles = [];

    /**
     * Indicates if Double should be used instead of Mockery to mock facades and container bindings.
     *
     * @var bool
     */
    protected static $usesDouble = false;

    /**
     * Indicates if the resolved instance should be cached.
     *
     * @var bool
     */
    protected static $cached = true;

    /**
     * Run a Closure when the facade has been resolved.
     *
     * @return void
     */
    public static function resolved(Closure $callback)
    {
        $accessor = static::getFacadeAccessor();

        if (static::$app->resolved($accessor) === true) {
            $callback(static::getFacadeRoot(), static::$app);
        }

        static::$app->afterResolving($accessor, function ($service, $app) use ($callback): void {
            $callback($service, $app);
        });
    }

    /**
     * Use Mockery instead of Double to mock facades and container bindings.
     *
     * @return void
     */
    public static function useMockery()
    {
        static::$usesDouble = false;
    }

    /**
     * Use Double instead of Mockery to mock facades and container bindings.
     *
     * @return void
     */
    public static function useDouble()
    {
        static::$usesDouble = true;
    }

    /**
     * Determine if Double is used instead of Mockery to mock facades and container bindings.
     *
     * @return bool
     */
    public static function usesDouble()
    {
        return static::$usesDouble;
    }

    /**
     * Convert the facade into a Mockery spy.
     *
     * @return \Mockery\MockInterface
     */
    public static function spy()
    {
        if (static::$usesDouble) {
            return static::getDouble() ?? static::createFreshDouble();
        }

        if (! static::isMock()) {
            $class = static::getMockableClass();

            return tap($class ? Mockery::spy($class) : Mockery::spy(), function ($spy): void {
                static::swap($spy);
            });
        }
    }

    /**
     * Initiate a partial mock on the facade.
     *
     * @return \Mockery\MockInterface
     */
    public static function partialMock()
    {
        if (static::$usesDouble) {
            $double = static::getDouble() ?? static::createFreshDouble();

            return $double->passthru();
        }

        $name = static::getFacadeAccessor();

        $mock = static::isMock()
            ? static::$resolvedInstance[$name]
            : static::createFreshMockInstance();

        return $mock->makePartial();
    }

    /**
     * Initiate a mock expectation on the facade.
     *
     * @return \Mockery\Expectation
     */
    public static function shouldReceive()
    {
        if (static::$usesDouble) {
            $double = static::getDouble() ?? static::createFreshDouble()->strict();

            return $double->allows(...func_get_args());
        }

        $name = static::getFacadeAccessor();

        $mock = static::isMock()
            ? static::$resolvedInstance[$name]
            : static::createFreshMockInstance();

        return $mock->shouldReceive(...func_get_args());
    }

    /**
     * Initiate a mock expectation on the facade.
     *
     * @return \Mockery\Expectation
     */
    public static function expects()
    {
        if (static::$usesDouble) {
            $double = static::getDouble() ?? static::createFreshDouble()->strict();

            return $double->expects(...func_get_args());
        }

        $name = static::getFacadeAccessor();

        $mock = static::isMock()
            ? static::$resolvedInstance[$name]
            : static::createFreshMockInstance();

        return $mock->expects(...func_get_args());
    }

    /**
     * Initiate a mock expectation that the given method is never called on the facade.
     *
     * @return \Mockery\Expectation
     */
    public static function shouldNotReceive()
    {
        if (static::$usesDouble) {
            $double = static::getDouble() ?? static::createFreshDouble()->strict();

            return $double->expects(...func_get_args())->never();
        }

        return static::getFacadeRoot()->shouldNotReceive(...func_get_args());
    }

    /**
     * Assert that the mocked facade received the given method.
     *
     * @param  string|null  $method
     * @param  array|null  $args
     * @return ($method is null ? \Mockery\HigherOrderMessage : \Mockery\VerificationDirector)
     */
    public static function shouldHaveReceived($method = null, $args = null)
    {
        if (static::$usesDouble) {
            $assertion = static::getDouble()->received($method);

            return is_null($args) ? $assertion : $assertion->with(...$args);
        }

        return static::getFacadeRoot()->shouldHaveReceived($method, $args);
    }

    /**
     * Assert that the mocked facade did not receive the given method.
     *
     * @param  string|null  $method
     * @param  array|null  $args
     * @return ($method is null ? \Mockery\HigherOrderMessage : null)
     */
    public static function shouldNotHaveReceived($method = null, $args = null)
    {
        if (static::$usesDouble) {
            $assertion = static::getDouble()->received($method);

            return (is_null($args) ? $assertion : $assertion->with(...$args))->never();
        }

        return static::getFacadeRoot()->shouldNotHaveReceived($method, $args);
    }

    /**
     * Create a fresh mock instance for the given class.
     *
     * @return \Mockery\MockInterface
     */
    protected static function createFreshMockInstance()
    {
        return tap(static::createMock(), function ($mock): void {
            static::swap($mock);

            $mock->shouldAllowMockingProtectedMethods();
        });
    }

    /**
     * Create a fresh mock instance for the given class.
     *
     * @return \Mockery\MockInterface
     */
    protected static function createMock()
    {
        $class = static::getMockableClass();

        return $class ? Mockery::mock($class) : Mockery::mock();
    }

    /**
     * Create a fresh double of the facade root.
     *
     * @return \JMac\Testing\DoubleInterface
     *
     * @throws \RuntimeException
     */
    protected static function createFreshDouble()
    {
        $root = static::getFacadeRoot();

        if (! $root) {
            throw new RuntimeException('A facade root has not been set.');
        }

        return tap(Double::for($root, override: true), function ($double) {
            static::swap($double->instance());

            static::$doubles[static::getFacadeAccessor()] = $double;
        });
    }

    /**
     * Determines whether a mock is set as the instance of the facade.
     *
     * @return bool
     */
    protected static function isMock()
    {
        $name = static::getFacadeAccessor();

        return isset(static::$resolvedInstance[$name]) &&
               static::$resolvedInstance[$name] instanceof LegacyMockInterface;
    }

    /**
     * Get the double set as the instance of the facade, if any.
     *
     * @return \JMac\Testing\DoubleInterface|null
     */
    protected static function getDouble()
    {
        $name = static::getFacadeAccessor();

        $instance = static::getFacadeRoot();

        if ($instance instanceof DoubleInterface) {
            return $instance;
        }

        if (isset(static::$doubles[$name]) && static::$doubles[$name]->instance() === $instance) {
            return static::$doubles[$name];
        }
    }

    /**
     * Get the mockable class for the bound instance.
     *
     * @return string|null
     */
    protected static function getMockableClass()
    {
        if ($root = static::getFacadeRoot()) {
            return $root::class;
        }
    }

    /**
     * Hotswap the underlying instance behind the facade.
     *
     * @param  mixed  $instance
     * @return void
     */
    public static function swap($instance)
    {
        static::$resolvedInstance[static::getFacadeAccessor()] = $instance;

        if (isset(static::$app)) {
            static::$app->instance(static::getFacadeAccessor(), $instance);
        }
    }

    /**
     * Determines whether a "fake" has been set as the facade instance.
     *
     * @return bool
     */
    public static function isFake()
    {
        $name = static::getFacadeAccessor();

        return isset(static::$resolvedInstance[$name]) &&
               static::$resolvedInstance[$name] instanceof Fake;
    }

    /**
     * Get the root object behind the facade.
     *
     * @return mixed
     */
    public static function getFacadeRoot()
    {
        return static::resolveFacadeInstance(static::getFacadeAccessor());
    }

    /**
     * Get the registered name of the component.
     *
     * @return string
     *
     * @throws \RuntimeException
     */
    protected static function getFacadeAccessor()
    {
        throw new RuntimeException('Facade does not implement getFacadeAccessor method.');
    }

    /**
     * Resolve the facade root instance from the container.
     *
     * @param  string  $name
     * @return mixed
     */
    protected static function resolveFacadeInstance($name)
    {
        if (isset(static::$resolvedInstance[$name])) {
            return static::$resolvedInstance[$name];
        }

        if (static::$app) {
            if (static::$cached) {
                return static::$resolvedInstance[$name] = static::$app[$name];
            }

            return static::$app[$name];
        }
    }

    /**
     * Clear a resolved facade instance.
     *
     * @param  ?string  $name
     * @return void
     */
    public static function clearResolvedInstance($name = null)
    {
        unset(static::$resolvedInstance[$name ?? static::getFacadeAccessor()]);
    }

    /**
     * Clear all of the resolved instances.
     *
     * @return void
     */
    public static function clearResolvedInstances()
    {
        static::$resolvedInstance = [];
        static::$doubles = [];
    }

    /**
     * Get the application default aliases.
     *
     * @return \Illuminate\Support\Collection
     */
    public static function defaultAliases()
    {
        return new Collection([
            'App' => App::class,
            'Arr' => Arr::class,
            'Artisan' => Artisan::class,
            'Auth' => Auth::class,
            'Benchmark' => Benchmark::class,
            'Blade' => Blade::class,
            'Broadcast' => Broadcast::class,
            'Bus' => Bus::class,
            'Cache' => Cache::class,
            'Concurrency' => Concurrency::class,
            'Config' => Config::class,
            'Context' => Context::class,
            'Cookie' => Cookie::class,
            'Crypt' => Crypt::class,
            'Date' => Date::class,
            'DB' => DB::class,
            'Eloquent' => Model::class,
            'Event' => Event::class,
            'File' => File::class,
            'Gate' => Gate::class,
            'Hash' => Hash::class,
            'Http' => Http::class,
            'Image' => Image::class,
            'Js' => Js::class,
            'Lang' => Lang::class,
            'Log' => Log::class,
            'Mail' => Mail::class,
            'Notification' => Notification::class,
            'Number' => Number::class,
            'Password' => Password::class,
            'Process' => Process::class,
            'Queue' => Queue::class,
            'RateLimiter' => RateLimiter::class,
            'Redirect' => Redirect::class,
            'Request' => Request::class,
            'Response' => Response::class,
            'Route' => Route::class,
            'Schedule' => Schedule::class,
            'Schema' => Schema::class,
            'Session' => Session::class,
            'Storage' => Storage::class,
            'Str' => Str::class,
            'Uri' => Uri::class,
            'URL' => URL::class,
            'Validator' => Validator::class,
            'View' => View::class,
            'Vite' => Vite::class,
            'Workflow' => Workflow::class,
        ]);
    }

    /**
     * Get the application instance behind the facade.
     *
     * @return \Illuminate\Contracts\Foundation\Application|null
     */
    public static function getFacadeApplication()
    {
        return static::$app;
    }

    /**
     * Set the application instance.
     *
     * @param  \Illuminate\Contracts\Foundation\Application|null  $app
     * @return void
     */
    public static function setFacadeApplication($app)
    {
        static::$app = $app;
    }

    /**
     * Handle dynamic, static calls to the object.
     *
     * @param  string  $method
     * @param  array  $args
     * @return mixed
     *
     * @throws \RuntimeException
     */
    public static function __callStatic($method, $args)
    {
        $instance = static::getFacadeRoot();

        if (! $instance) {
            throw new RuntimeException('A facade root has not been set.');
        }

        return $instance->$method(...$args);
    }
}
