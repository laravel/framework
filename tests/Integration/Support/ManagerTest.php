<?php

namespace Illuminate\Tests\Integration\Support;

use Illuminate\Config\Repository;
use Illuminate\Support\Manager;
use Illuminate\Tests\Integration\Support\Fixtures\NullableManager;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use stdClass;

final class ManagerTest extends TestCase
{
    public function testDefaultDriverCannotBeNull(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new NullableManager($this->app))->driver();
    }

    public function testCustomDriverClosureBoundObjectIsManager(): void
    {
        $manager = new NullableManager($this->app);
        $manager->extend(self::class, fn () => $this);
        $this->assertSame($manager, $manager->driver(self::class));
    }

    public function testCustomDriverStaticClosure(): void
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;

        $manager->extend(self::class, static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->driver(self::class));
    }

    public function testInvokableObjectDriverClosure(): void
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;
        $creator = new CustomDriver($driver);

        $manager->extend(self::class, $creator(...));
        $this->assertSame($driver, $manager->driver(self::class));
    }

    public function testEnumDriverCanBeResolved(): void
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;

        $manager->extend('my_driver', static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->driver(ManagerDriverName::MyDriver));
    }

    public function testEnumDriverIsCached(): void
    {
        $manager = new NullableManager($this->app);

        $manager->extend('my_driver', static fn (): stdClass => new stdClass);

        $driver1 = $manager->driver(ManagerDriverName::MyDriver);
        $driver2 = $manager->driver(ManagerDriverName::MyDriver);

        $this->assertSame($driver1, $driver2);
    }

    public function testEnumDriverMatchesStringDriver(): void
    {
        $manager = new NullableManager($this->app);

        $manager->extend('my_driver', static fn (): stdClass => new stdClass);

        $fromEnum = $manager->driver(ManagerDriverName::MyDriver);
        $fromString = $manager->driver('my_driver');

        $this->assertSame($fromEnum, $fromString);
    }

    public function testUnitEnumDriverCanBeResolved(): void
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;

        $manager->extend('MyDriver', static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->driver(ManagerUnitDriverName::MyDriver));
    }

    public function testDefaultDriverCanBeBackedEnum(): void
    {
        $manager = $this->managerWithDefault(ManagerDriverName::MyDriver);
        $driver = new stdClass;

        $manager->extend('my_driver', static fn (): stdClass => $driver);

        $this->assertSame($driver, $manager->driver());
        $this->assertSame($driver, $manager->driver('my_driver'));
        $this->assertSame(['my_driver' => $driver], $manager->getDrivers());
    }

    public function testDefaultDriverCanBeUnitEnum(): void
    {
        $manager = $this->managerWithDefault(ManagerUnitDriverName::MyDriver);
        $driver = new stdClass;

        $manager->extend('MyDriver', static fn (): stdClass => $driver);

        $this->assertSame($driver, $manager->driver());
        $this->assertSame(['MyDriver' => $driver], $manager->getDrivers());
    }

    public function testDefaultEnumDriverUsesCreateMethod(): void
    {
        $manager = $this->managerWithDefault(ManagerDriverName::MyDriver);

        $this->assertSame('created', $manager->driver());
    }

    public function testSettingTheContainerUsesItsConfiguration(): void
    {
        $manager = $this->app->make('session');

        $container = clone $this->app;
        $container->instance('config', new Repository(['session' => ['driver' => 'null', 'lifetime' => 120]]));

        $this->assertSame($manager, $manager->setContainer($container));
        $this->assertSame($container, $manager->getContainer());
        $this->assertSame('null', $manager->getDefaultDriver());
    }

    protected function managerWithDefault($default)
    {
        return new class($this->app, $default) extends Manager
        {
            public function __construct($container, protected $default)
            {
                parent::__construct($container);
            }

            public function getDefaultDriver()
            {
                return $this->default;
            }

            protected function createMyDriverDriver(): string
            {
                return 'created';
            }
        };
    }
}

class CustomDriver
{
    public function __construct(private readonly object $object)
    {
    }

    public function __invoke(): object
    {
        return $this->object;
    }
}

enum ManagerDriverName: string
{
    case MyDriver = 'my_driver';
}

enum ManagerUnitDriverName
{
    case MyDriver;
}
