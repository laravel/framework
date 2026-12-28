<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\RegisterFacades;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Testing\Fakes\EventFake;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator as TranslatorImpl;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function sprintf;

final class FoundationApplicationTest extends TestCase
{
    public function testSetLocaleSetsLocaleAndFiresLocaleChangedEvent(): void
    {
        $app = new Application;

        $app['config'] = $config = new Repository(['app' => ['locale' => 'bar']]);
        $app['translator'] = $trans = new TranslatorImpl(new ArrayLoader, 'bar');
        $app['events'] = $events = new EventFake(new Dispatcher);

        $app->setLocale('foo');

        $this->assertSame('foo', $config->get('app.locale'));
        $this->assertSame('foo', $trans->getLocale());

        $events->assertDispatchedOnce(LocaleUpdated::class);
        $events->assertDispatched(LocaleUpdated::class, function (LocaleUpdated $event): bool {
            return $event->locale === 'foo' && $event->previousLocale === 'bar';
        });
    }

    public function testServiceProvidersAreCorrectlyRegistered(): void
    {
        $app = new Application;
        $provider = new ApplicationBasicServiceProviderStub($app);
        $app->register($provider);

        $this->assertArrayHasKey($provider::class, $app->getLoadedProviders());
    }

    public function testClassesAreBoundWhenServiceProviderIsRegistered(): void
    {
        $app = new Application;
        $app->register($provider = new class($app) extends ServiceProvider
        {
            public $bindings = [
                AbstractClass::class => ConcreteClass::class,
            ];
        });

        $this->assertArrayHasKey($provider::class, $app->getLoadedProviders());

        $instance = $app->make(AbstractClass::class);

        $this->assertInstanceOf(ConcreteClass::class, $instance);
        $this->assertNotSame($instance, $app->make(AbstractClass::class));
    }

    public function testSingletonsAreCreatedWhenServiceProviderIsRegistered(): void
    {
        $app = new Application;
        $app->register($provider = new class($app) extends ServiceProvider
        {
            public $singletons = [
                NonContractBackedClass::class,
                AbstractClass::class => ConcreteClass::class,
            ];
        });

        $this->assertArrayHasKey($provider::class, $app->getLoadedProviders());

        $instance = $app->make(AbstractClass::class);

        $this->assertInstanceOf(ConcreteClass::class, $instance);
        $this->assertSame($instance, $app->make(AbstractClass::class));

        $instance = $app->make(NonContractBackedClass::class);

        $this->assertInstanceOf(NonContractBackedClass::class, $instance);
        $this->assertSame($instance, $app->make(NonContractBackedClass::class));
    }

    public function testServiceProvidersAreCorrectlyRegisteredWhenRegisterMethodIsNotFilled(): void
    {
        $app = new Application;
        $provider = new class($app) extends ServiceProvider {
        };
        $app->register($provider);

        $this->assertArrayHasKey($provider::class, $app->getLoadedProviders());
    }

    public function testServiceProvidersCouldBeLoaded(): void
    {
        $app = new Application;
        $provider = new class($app) extends ServiceProvider {
        };
        $app->register($provider);

        $this->assertTrue($app->providerIsLoaded($provider::class));
        $this->assertFalse($app->providerIsLoaded(ApplicationBasicServiceProviderStub::class));
    }

    public function testResolvedServicesFireBeforeResolvingCallbacks(): void
    {
        $app = new Application;
        $app->instance('foo', $foo = new stdClass);

        $resolving = 0;

        $app->beforeResolving('foo', function () use (&$resolving): void {
            $resolving++;
        });

        $this->assertSame($foo, $app->make('foo'));
        $this->assertSame(1, $resolving);
    }

    public function testResolvedServicesMayBeReplaced(): void
    {
        $app = new Application;
        $app->instance('foo', new stdClass);
        $app->make('foo');
        $app->instance('foo', $foo = new stdClass);

        $this->assertSame($foo, $app->make('foo'));
    }

    public function testParametersAreUsedWhenAServiceWasResolved(): void
    {
        $app = new Application;
        $app->singleton('foo', fn ($app, $parameters) => $parameters);

        $this->assertSame([], $app->make('foo'));
        $this->assertSame(['id' => 1], $app->make('foo', ['id' => 1]));
    }

    public function testDeferredServicesMarkedAsBound(): void
    {
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationDeferredServiceProviderStub::class]);
        $this->assertTrue($app->bound('foo'));
        $this->assertSame('foo', $app->make('foo'));
    }

    public function testDeferredServicesAreSharedProperly(): void
    {
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationDeferredSharedServiceProviderStub::class]);
        $this->assertTrue($app->bound('foo'));
        $one = $app->make('foo');
        $two = $app->make('foo');
        $this->assertInstanceOf(stdClass::class, $one);
        $this->assertInstanceOf(stdClass::class, $two);
        $this->assertSame($one, $two);
    }

    public function testDeferredServicesCanBeExtended(): void
    {
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationDeferredServiceProviderStub::class]);
        $app->extend('foo', function ($instance, $container): string {
            return $instance.'bar';
        });
        $this->assertSame('foobar', $app->make('foo'));
    }

    public function testDeferredServiceProviderIsRegisteredOnlyOnce(): void
    {
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationDeferredServiceProviderCountStub::class]);
        $obj = $app->make('foo');
        $this->assertInstanceOf(stdClass::class, $obj);
        $this->assertSame($obj, $app->make('foo'));
        $this->assertEquals(1, ApplicationDeferredServiceProviderCountStub::$count);
    }

    public function testDeferredServiceDontRunWhenInstanceSet(): void
    {
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationDeferredServiceProviderStub::class]);
        $app->instance('foo', 'bar');
        $instance = $app->make('foo');
        $this->assertSame('bar', $instance);
    }

    public function testDeferredServicesAreLazilyInitialized(): void
    {
        ApplicationDeferredServiceProviderStub::$initialized = false;
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationDeferredServiceProviderStub::class]);
        $this->assertTrue($app->bound('foo'));
        $this->assertFalse(ApplicationDeferredServiceProviderStub::$initialized);
        $app->extend('foo', function ($instance, $container): string {
            return $instance.'bar';
        });
        $this->assertFalse(ApplicationDeferredServiceProviderStub::$initialized);
        $this->assertSame('foobar', $app->make('foo'));
        $this->assertTrue(ApplicationDeferredServiceProviderStub::$initialized);
    }

    public function testDeferredServicesCanRegisterFactories(): void
    {
        $app = new Application;
        $app->setDeferredServices(['foo' => ApplicationFactoryProviderStub::class]);
        $this->assertTrue($app->bound('foo'));
        $this->assertEquals(1, $app->make('foo'));
        $this->assertEquals(2, $app->make('foo'));
        $this->assertEquals(3, $app->make('foo'));
    }

    public function testSingleProviderCanProvideMultipleDeferredServices(): void
    {
        $app = new Application;
        $app->setDeferredServices([
            'foo' => ApplicationMultiProviderStub::class,
            'bar' => ApplicationMultiProviderStub::class,
        ]);
        $this->assertSame('foo', $app->make('foo'));
        $this->assertSame('foobar', $app->make('bar'));
    }

    public function testDeferredServiceIsLoadedWhenAccessingImplementationThroughInterface(): void
    {
        $app = new Application;
        $app->setDeferredServices([
            SampleInterface::class => InterfaceToImplementationDeferredServiceProvider::class,
            SampleImplementation::class => SampleImplementationDeferredServiceProvider::class,
        ]);
        $instance = $app->make(SampleInterface::class);
        $this->assertSame('foo', $instance->getPrimitive());
    }

    public function testEnvironment(): void
    {
        $app = new Application;
        $app['env'] = 'foo';

        $this->assertSame('foo', $app->environment());

        $this->assertTrue($app->environment('foo'));
        $this->assertTrue($app->environment('f*'));
        $this->assertTrue($app->environment('foo', 'bar'));
        $this->assertTrue($app->environment(['foo', 'bar']));

        $this->assertFalse($app->environment('qux'));
        $this->assertFalse($app->environment('q*'));
        $this->assertFalse($app->environment('qux', 'bar'));
        $this->assertFalse($app->environment(['qux', 'bar']));
    }

    public function testEnvironmentWithEnums(): void
    {
        $app = new Application;
        $app['env'] = 'staging';

        $this->assertTrue($app->environment(ApplicationTestEnvironment::Staging));
        $this->assertTrue($app->environment(ApplicationTestEnvironment::Local, ApplicationTestEnvironment::Staging));
        $this->assertTrue($app->environment([ApplicationTestEnvironment::Local, ApplicationTestEnvironment::Staging]));
        $this->assertTrue($app->environment(['local', ApplicationTestEnvironment::Staging]));
        $this->assertTrue($app->environment(ApplicationTestUnitEnvironment::staging));

        $this->assertFalse($app->environment(ApplicationTestEnvironment::Local));
        $this->assertFalse($app->environment([ApplicationTestEnvironment::Local, 'production']));
    }

    public function testEnvironmentHelpers(): void
    {
        $local = new Application;
        $local['env'] = 'local';

        $this->assertTrue($local->isLocal());
        $this->assertFalse($local->isProduction());
        $this->assertFalse($local->runningUnitTests());

        $production = new Application;
        $production['env'] = 'production';

        $this->assertTrue($production->isProduction());
        $this->assertFalse($production->isLocal());
        $this->assertFalse($production->runningUnitTests());

        $testing = new Application;
        $testing['env'] = 'testing';

        $this->assertTrue($testing->runningUnitTests());
        $this->assertFalse($testing->isLocal());
        $this->assertFalse($testing->isProduction());
    }

    public function testDebugHelper(): void
    {
        $debugOff = new Application;
        $debugOff['config'] = new Repository(['app' => ['debug' => false]]);

        $this->assertFalse($debugOff->hasDebugModeEnabled());

        $debugOn = new Application;
        $debugOn['config'] = new Repository(['app' => ['debug' => true]]);

        $this->assertTrue($debugOn->hasDebugModeEnabled());
    }

    public function testMethodAfterLoadingEnvironmentAddsClosure(): void
    {
        $app = new Application;
        $closure = function (): void {
            //
        };
        $app->afterLoadingEnvironment($closure);
        $this->assertArrayHasKey(0, $app['events']->getListeners('bootstrapped: Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables'));
    }

    public function testBeforeBootstrappingAddsClosure(): void
    {
        $app = new Application;
        $closure = function (): void {
            //
        };
        $app->beforeBootstrapping(RegisterFacades::class, $closure);
        $this->assertArrayHasKey(0, $app['events']->getListeners('bootstrapping: Illuminate\Foundation\Bootstrap\RegisterFacades'));
    }

    public function testTerminationTests(): void
    {
        $app = new Application;

        $result = [];
        $callback1 = function () use (&$result): void {
            $result[] = 1;
        };

        $callback2 = function () use (&$result): void {
            $result[] = 2;
        };

        $callback3 = function () use (&$result): void {
            $result[] = 3;
        };

        $app->terminating($callback1);
        $app->terminating($callback2);
        $app->terminating($callback3);

        $app->terminate();

        $this->assertEquals([1, 2, 3], $result);
    }

    public function testAfterBootstrappingAddsClosure(): void
    {
        $app = new Application;
        $closure = function (): void {
            //
        };
        $app->afterBootstrapping(RegisterFacades::class, $closure);
        $this->assertArrayHasKey(0, $app['events']->getListeners('bootstrapped: Illuminate\Foundation\Bootstrap\RegisterFacades'));
    }

    public function testTerminationCallbacksCanAcceptAtNotation(): void
    {
        $app = new Application;
        $app->terminating(ConcreteTerminator::class.'@terminate');

        $app->terminate();

        $this->assertEquals(1, ConcreteTerminator::$counter);
    }

    public function testBootingCallbacks(): void
    {
        $application = new Application;

        $counter = 0;
        $closure = function ($app) use (&$counter, $application): void {
            $counter++;
            $this->assertSame($application, $app);
        };

        $closure2 = function ($app) use (&$counter, $application): void {
            $counter++;
            $this->assertSame($application, $app);
        };

        $application->booting($closure);
        $application->booting($closure2);

        $application->boot();

        $this->assertEquals(2, $counter);
    }

    public function testBootConsoleIsCalledWhenRunningInConsole(): void
    {
        $application = new Application;
        $provider = new class($application) extends ServiceProvider
        {
            public array $calls = [];

            public function boot(): void
            {
                $this->calls[] = 'boot';
            }

            public function bootConsole(): void
            {
                $this->calls[] = 'bootConsole';
            }
        };

        $application->register($provider);
        $application->boot();

        $this->assertSame(['boot', 'bootConsole'], $provider->calls);
    }

    public function testBootConsoleIsNotCalledWhenNotRunningInConsole(): void
    {
        $application = new Application;
        $this->setRunningInConsole($application, false);

        $provider = new class($application) extends ServiceProvider
        {
            public array $calls = [];

            public function boot(): void
            {
                $this->calls[] = 'boot';
            }

            public function bootConsole(): void
            {
                $this->calls[] = 'bootConsole';
            }
        };

        $application->register($provider);
        $application->boot();

        $this->assertSame(['boot'], $provider->calls);
    }

    public function testBootConsoleMayResolveDependenciesFromTheContainer(): void
    {
        $application = new Application;
        $application->instance(stdClass::class, $dependency = new stdClass);

        $provider = new class($application) extends ServiceProvider
        {
            public mixed $resolved = null;

            public function bootConsole(stdClass $dependency): void
            {
                $this->resolved = $dependency;
            }
        };

        $application->register($provider);
        $application->boot();

        $this->assertSame($dependency, $provider->resolved);
    }

    public function testBootConsoleIsCalledWhenProviderIsRegisteredAfterApplicationBoot(): void
    {
        $application = new Application;
        $application->boot();

        $provider = new class($application) extends ServiceProvider
        {
            public bool $bootedConsole = false;

            public function bootConsole(): void
            {
                $this->bootedConsole = true;
            }
        };

        $application->register($provider);

        $this->assertTrue($provider->bootedConsole);
    }

    public function testBootedCallbacksRunAfterBootConsole(): void
    {
        $application = new Application;
        $order = [];

        $provider = new class($application) extends ServiceProvider
        {
            public array $order = [];

            public function boot(): void
            {
                $this->order[] = 'boot';
            }

            public function bootConsole(): void
            {
                $this->order[] = 'bootConsole';
            }
        };

        $provider->booted(function () use (&$order, $provider): void {
            $order = $provider->order;
            $order[] = 'booted';
        });

        $application->register($provider);
        $application->boot();

        $this->assertSame(['boot', 'bootConsole', 'booted'], $order);
    }

    public function testBootedCallbacks(): void
    {
        $application = new Application;

        $counter = 0;
        $closure = function ($app) use (&$counter, $application): void {
            $counter++;
            $this->assertSame($application, $app);
        };

        $closure2 = function ($app) use (&$counter, $application): void {
            $counter++;
            $this->assertSame($application, $app);
        };

        $closure3 = function ($app) use (&$counter, $application): void {
            $counter++;
            $this->assertSame($application, $app);
        };

        $application->booting($closure);
        $application->booted($closure);
        $application->booted($closure2);
        $application->boot();

        $this->assertEquals(3, $counter);

        $application->booted($closure3);

        $this->assertEquals(4, $counter);
    }

    public function testGetNamespace(): void
    {
        $app1 = new Application(realpath(__DIR__.'/Fixtures/laravel1'));
        $app2 = new Application(realpath(__DIR__.'/Fixtures/laravel2'));

        $this->assertSame('Laravel\\One\\', $app1->getNamespace());
        $this->assertSame('Laravel\\Two\\', $app2->getNamespace());
    }

    public function testCachePathsResolveToBootstrapCacheDirectory(): void
    {
        $app = new Application('/base/path');

        $ds = DIRECTORY_SEPARATOR;
        $this->assertSame('/base/path'.$ds.'bootstrap'.$ds.'cache/services.php', $app->getCachedServicesPath());
        $this->assertSame('/base/path'.$ds.'bootstrap'.$ds.'cache/packages.php', $app->getCachedPackagesPath());
        $this->assertSame('/base/path'.$ds.'bootstrap'.$ds.'cache/config.php', $app->getCachedConfigPath());
        $this->assertSame('/base/path'.$ds.'bootstrap'.$ds.'cache/routes-v7.php', $app->getCachedRoutesPath());
        $this->assertSame('/base/path'.$ds.'bootstrap'.$ds.'cache/events.php', $app->getCachedEventsPath());
        $this->assertSame('/base/path'.$ds.'bootstrap'.$ds.'cache/preload.php', $app->getCachedPreloadPath());
    }

    public function testEnvPathsAreUsedForCachePathsWhenSpecified(): void
    {
        $app = new Application('/base/path');
        $_SERVER['APP_SERVICES_CACHE'] = '/absolute/path/services.php';
        $_SERVER['APP_PACKAGES_CACHE'] = '/absolute/path/packages.php';
        $_SERVER['APP_CONFIG_CACHE'] = '/absolute/path/config.php';
        $_SERVER['APP_ROUTES_CACHE'] = '/absolute/path/routes.php';
        $_SERVER['APP_EVENTS_CACHE'] = '/absolute/path/events.php';

        $this->assertSame('/absolute/path/services.php', $app->getCachedServicesPath());
        $this->assertSame('/absolute/path/packages.php', $app->getCachedPackagesPath());
        $this->assertSame('/absolute/path/config.php', $app->getCachedConfigPath());
        $this->assertSame('/absolute/path/routes.php', $app->getCachedRoutesPath());
        $this->assertSame('/absolute/path/events.php', $app->getCachedEventsPath());

        unset(
            $_SERVER['APP_SERVICES_CACHE'],
            $_SERVER['APP_PACKAGES_CACHE'],
            $_SERVER['APP_CONFIG_CACHE'],
            $_SERVER['APP_ROUTES_CACHE'],
            $_SERVER['APP_EVENTS_CACHE']
        );
    }

    public function testEnvPathsAreUsedAndMadeAbsoluteForCachePathsWhenSpecifiedAsRelative(): void
    {
        $app = new Application('/base/path');
        $_SERVER['APP_SERVICES_CACHE'] = 'relative/path/services.php';
        $_SERVER['APP_PACKAGES_CACHE'] = 'relative/path/packages.php';
        $_SERVER['APP_CONFIG_CACHE'] = 'relative/path/config.php';
        $_SERVER['APP_ROUTES_CACHE'] = 'relative/path/routes.php';
        $_SERVER['APP_EVENTS_CACHE'] = 'relative/path/events.php';

        $ds = DIRECTORY_SEPARATOR;
        $this->assertSame('/base/path'.$ds.'relative/path/services.php', $app->getCachedServicesPath());
        $this->assertSame('/base/path'.$ds.'relative/path/packages.php', $app->getCachedPackagesPath());
        $this->assertSame('/base/path'.$ds.'relative/path/config.php', $app->getCachedConfigPath());
        $this->assertSame('/base/path'.$ds.'relative/path/routes.php', $app->getCachedRoutesPath());
        $this->assertSame('/base/path'.$ds.'relative/path/events.php', $app->getCachedEventsPath());

        unset(
            $_SERVER['APP_SERVICES_CACHE'],
            $_SERVER['APP_PACKAGES_CACHE'],
            $_SERVER['APP_CONFIG_CACHE'],
            $_SERVER['APP_ROUTES_CACHE'],
            $_SERVER['APP_EVENTS_CACHE']
        );
    }

    public function testEnvPathsAreUsedAndMadeAbsoluteForCachePathsWhenSpecifiedAsRelativeWithNullBasePath(): void
    {
        $app = new Application;
        $_SERVER['APP_SERVICES_CACHE'] = 'relative/path/services.php';
        $_SERVER['APP_PACKAGES_CACHE'] = 'relative/path/packages.php';
        $_SERVER['APP_CONFIG_CACHE'] = 'relative/path/config.php';
        $_SERVER['APP_ROUTES_CACHE'] = 'relative/path/routes.php';
        $_SERVER['APP_EVENTS_CACHE'] = 'relative/path/events.php';

        $ds = DIRECTORY_SEPARATOR;
        $this->assertSame($ds.'relative/path/services.php', $app->getCachedServicesPath());
        $this->assertSame($ds.'relative/path/packages.php', $app->getCachedPackagesPath());
        $this->assertSame($ds.'relative/path/config.php', $app->getCachedConfigPath());
        $this->assertSame($ds.'relative/path/routes.php', $app->getCachedRoutesPath());
        $this->assertSame($ds.'relative/path/events.php', $app->getCachedEventsPath());

        unset(
            $_SERVER['APP_SERVICES_CACHE'],
            $_SERVER['APP_PACKAGES_CACHE'],
            $_SERVER['APP_CONFIG_CACHE'],
            $_SERVER['APP_ROUTES_CACHE'],
            $_SERVER['APP_EVENTS_CACHE']
        );
    }

    public function testEnvPathsAreAbsoluteInWindows(): void
    {
        $app = new Application(__DIR__);
        $app->addAbsoluteCachePathPrefix('C:');
        $_SERVER['APP_SERVICES_CACHE'] = 'C:\framework\services.php';
        $_SERVER['APP_PACKAGES_CACHE'] = 'C:\framework\packages.php';
        $_SERVER['APP_CONFIG_CACHE'] = 'C:\framework\config.php';
        $_SERVER['APP_ROUTES_CACHE'] = 'C:\framework\routes.php';
        $_SERVER['APP_EVENTS_CACHE'] = 'C:\framework\events.php';

        $this->assertSame('C:\framework\services.php', $app->getCachedServicesPath());
        $this->assertSame('C:\framework\packages.php', $app->getCachedPackagesPath());
        $this->assertSame('C:\framework\config.php', $app->getCachedConfigPath());
        $this->assertSame('C:\framework\routes.php', $app->getCachedRoutesPath());
        $this->assertSame('C:\framework\events.php', $app->getCachedEventsPath());

        unset(
            $_SERVER['APP_SERVICES_CACHE'],
            $_SERVER['APP_PACKAGES_CACHE'],
            $_SERVER['APP_CONFIG_CACHE'],
            $_SERVER['APP_ROUTES_CACHE'],
            $_SERVER['APP_EVENTS_CACHE']
        );
    }

    public function testMacroable(): void
    {
        $app = new Application;
        $app['env'] = 'foo';

        $app->macro('foo', function () {
            return $this->environment('foo');
        });

        $this->assertTrue($app->foo());

        $app['env'] = 'bar';

        $this->assertFalse($app->foo());
    }

    public function testUseConfigPath(): void
    {
        $app = new Application;
        $app->useConfigPath(__DIR__.'/Fixtures/config');
        $app->bootstrapWith([\Illuminate\Foundation\Bootstrap\LoadConfiguration::class]);

        $this->assertSame('bar', $app->make('config')->get('app.foo'));
    }

    public function testMergingConfig(): void
    {
        $app = new Application;
        $app->useConfigPath(__DIR__.'/Fixtures/config');
        $app->bootstrapWith([\Illuminate\Foundation\Bootstrap\LoadConfiguration::class]);

        $config = $app->make('config');

        $this->assertSame('UTC', $config->get('app.timezone'));
        $this->assertSame('bar', $config->get('app.foo'));

        $this->assertSame('overwrite', $config->get('broadcasting.default'));
        $this->assertSame('broadcasting', $config->get('broadcasting.custom_option'));
        $this->assertIsArray($config->get('broadcasting.connections.pusher'));
        $this->assertSame(['overwrite' => true], $config->get('broadcasting.connections.reverb'));
        $this->assertSame(['merge' => true], $config->get('broadcasting.connections.new'));

        $this->assertSame('overwrite', $config->get('cache.default'));
        $this->assertSame('cache', $config->get('cache.custom_option'));
        $this->assertIsArray($config->get('cache.stores.database'));
        $this->assertSame(['overwrite' => true], $config->get('cache.stores.array'));
        $this->assertSame(['merge' => true], $config->get('cache.stores.new'));

        $this->assertSame('overwrite', $config->get('database.default'));
        $this->assertSame('database', $config->get('database.custom_option'));
        $this->assertIsArray($config->get('database.connections.pgsql'));
        $this->assertSame(['overwrite' => true], $config->get('database.connections.mysql'));
        $this->assertSame(['merge' => true], $config->get('database.connections.new'));

        $this->assertSame('overwrite', $config->get('filesystems.default'));
        $this->assertSame('filesystems', $config->get('filesystems.custom_option'));
        $this->assertIsArray($config->get('filesystems.disks.s3'));
        $this->assertSame(['overwrite' => true], $config->get('filesystems.disks.local'));
        $this->assertSame(['merge' => true], $config->get('filesystems.disks.new'));

        $this->assertSame('overwrite', $config->get('logging.default'));
        $this->assertSame('logging', $config->get('logging.custom_option'));
        $this->assertIsArray($config->get('logging.channels.single'));
        $this->assertSame(['overwrite' => true], $config->get('logging.channels.stack'));
        $this->assertSame(['merge' => true], $config->get('logging.channels.new'));

        $this->assertSame('overwrite', $config->get('mail.default'));
        $this->assertSame('mail', $config->get('mail.custom_option'));
        $this->assertIsArray($config->get('mail.mailers.ses'));
        $this->assertSame(['overwrite' => true], $config->get('mail.mailers.smtp'));
        $this->assertSame(['merge' => true], $config->get('mail.mailers.new'));

        $this->assertSame('overwrite', $config->get('queue.default'));
        $this->assertSame('queue', $config->get('queue.custom_option'));
        $this->assertIsArray($config->get('queue.connections.redis'));
        $this->assertSame(['overwrite' => true], $config->get('queue.connections.database'));
        $this->assertSame(['merge' => true], $config->get('queue.connections.new'));
    }

    public function testAbortThrowsNotFoundHttpException(): void
    {
        $this->expectExceptionObject(new NotFoundHttpException('Page was not found'));

        $app = new Application();
        $app->abort(404, 'Page was not found');
    }

    public function testAbortThrowsHttpException(): void
    {
        $this->expectExceptionObject(new HttpException(400, 'Request is bad'));

        $app = new Application();
        $app->abort(400, 'Request is bad');
    }

    public function testAbortAcceptsHeaders(): void
    {
        try {
            $app = new Application();
            $app->abort(400, 'Bad request', ['X-FOO' => 'BAR']);
            $this->fail(sprintf('abort must throw an %s.', HttpException::class));
        } catch (HttpException $exception) {
            $this->assertSame(['X-FOO' => 'BAR'], $exception->getHeaders());
        }
    }

    public function test_routes_are_cached(): void
    {
        $app = new Application();
        $app->instance('routes.cached', true);
        $this->assertTrue($app->routesAreCached());
    }

    public function test_routes_are_not_cached_by_instance_falls_back_to_file(): void
    {
        $app = new Application();
        $files = new FileExistsFake;
        $app->instance('files', $files);

        $this->assertFalse($app->routesAreCached());
        $this->assertStringContainsString('routes-v7.php', $files->pathRequested);
    }

    public function test_events_are_cached_uses_container_instance(): void
    {
        $app = new Application();
        $app->instance('events.cached', true);
        $files = new FileExistsFake;
        $app->instance('files', $files);

        $this->assertTrue($app->eventsAreCached());
        $this->assertFalse(isset($files->pathRequested));
    }

    public function test_events_are_cached_checks_filesystem_if_not_set(): void
    {
        $app = new Application();
        $files = new FileExistsFake;
        $app->instance('files', $files);

        $this->assertFalse($app->eventsAreCached());
        $this->assertStringContainsString('events.php', $files->pathRequested);
        $this->assertTrue($app->bound('events.cached'));
        $this->assertFalse($app->make('events.cached'));
    }

    public function testCoreContainerAliasesAreRegisteredByDefault(): void
    {
        $app = new Application();

        $this->assertTrue($app->isAlias(\Illuminate\Contracts\Translation\Translator::class));
        $this->assertSame('translator', $app->getAlias(\Illuminate\Contracts\Translation\Translator::class));
        $this->assertTrue($app->isAlias(\Illuminate\Contracts\Auth\PasswordBrokerFactory::class));
        $this->assertSame('auth.password', $app->getAlias(\Illuminate\Contracts\Auth\PasswordBrokerFactory::class));
        $this->assertTrue($app->isAlias(\Illuminate\Contracts\Auth\PasswordBroker::class));
        $this->assertSame('auth.password.broker', $app->getAlias(\Illuminate\Contracts\Auth\PasswordBroker::class));
    }

    protected function setRunningInConsole(Application $application, bool $runningInConsole): void
    {
        (function () use ($runningInConsole): void {
            $this->isRunningInConsole = $runningInConsole;
        })->call($application);
    }
}

class ApplicationBasicServiceProviderStub extends ServiceProvider
{
    public function boot(): void
    {
        //
    }

    public function register(): void
    {
        //
    }
}

class ApplicationDeferredSharedServiceProviderStub extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->singleton('foo', function (): stdClass {
            return new stdClass;
        });
    }
}

class ApplicationDeferredServiceProviderCountStub extends ServiceProvider implements DeferrableProvider
{
    public static $count = 0;

    public function register(): void
    {
        static::$count++;
        $this->app['foo'] = new stdClass;
    }
}

class ApplicationDeferredServiceProviderStub extends ServiceProvider implements DeferrableProvider
{
    public static $initialized = false;

    public function register(): void
    {
        static::$initialized = true;
        $this->app['foo'] = 'foo';
    }
}

interface SampleInterface
{
    public function getPrimitive();
}

class SampleImplementation implements SampleInterface
{
    public function __construct(private $primitive)
    {
    }

    public function getPrimitive()
    {
        return $this->primitive;
    }
}

class InterfaceToImplementationDeferredServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->bind(SampleInterface::class, SampleImplementation::class);
    }
}

class SampleImplementationDeferredServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->when(SampleImplementation::class)->needs('$primitive')->give(function (): string {
            return 'foo';
        });
    }
}

class ApplicationFactoryProviderStub extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->bind('foo', function () {
            static $count = 0;

            return ++$count;
        });
    }
}

class ApplicationMultiProviderStub extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->singleton('foo', function (): string {
            return 'foo';
        });
        $this->app->singleton('bar', function ($app): string {
            return $app['foo'].'bar';
        });
    }
}

abstract class AbstractClass
{
    //
}

class ConcreteClass extends AbstractClass
{
    //
}

class NonContractBackedClass
{
    //
}

class ConcreteTerminator
{
    public static $counter = 0;

    public function terminate()
    {
        return self::$counter++;
    }
}

class FileExistsFake
{
    public string $pathRequested;

    public function exists(string $path): bool
    {
        $this->pathRequested = $path;

        return false;
    }
}

enum ApplicationTestEnvironment: string
{
    case Local = 'local';
    case Staging = 'staging';
}

enum ApplicationTestUnitEnvironment
{
    case staging;
}
