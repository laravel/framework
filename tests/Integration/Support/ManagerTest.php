<?php

namespace Illuminate\Tests\Integration\Support;

use Illuminate\Support\Manager;
use Illuminate\Tests\Integration\Support\Fixtures\NullableManager;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use stdClass;

class ManagerTest extends TestCase
{
    public function testDefaultDriverCannotBeNull()
    {
        $this->expectException(InvalidArgumentException::class);

        (new NullableManager($this->app))->driver();
    }

    public function testCustomDriverClosureBoundObjectIsManager()
    {
        $manager = new NullableManager($this->app);
        $manager->extend(self::class, fn () => $this);
        $this->assertSame($manager, $manager->driver(self::class));
    }

    public function testCustomDriverStaticClosure()
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;

        $manager->extend(self::class, static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->driver(self::class));
    }

    public function testInvokableObjectDriverClosure()
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;
        $creator = new CustomDriver($driver);

        $manager->extend(self::class, $creator(...));
        $this->assertSame($driver, $manager->driver(self::class));
    }

    public function testEnumDriverCanBeResolved()
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;

        $manager->extend('my_driver', static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->driver(ManagerDriverName::MyDriver));
    }

    public function testEnumDriverIsCached()
    {
        $manager = new NullableManager($this->app);

        $manager->extend('my_driver', static fn (): stdClass => new stdClass);

        $driver1 = $manager->driver(ManagerDriverName::MyDriver);
        $driver2 = $manager->driver(ManagerDriverName::MyDriver);

        $this->assertSame($driver1, $driver2);
    }

    public function testEnumDriverMatchesStringDriver()
    {
        $manager = new NullableManager($this->app);

        $manager->extend('my_driver', static fn (): stdClass => new stdClass);

        $fromEnum = $manager->driver(ManagerDriverName::MyDriver);
        $fromString = $manager->driver('my_driver');

        $this->assertSame($fromEnum, $fromString);
    }

    public function testUnitEnumDriverCanBeResolved()
    {
        $manager = new NullableManager($this->app);
        $driver = new stdClass;

        $manager->extend('MyDriver', static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->driver(ManagerUnitDriverName::MyDriver));
    }

    public function testDefaultDriverCanBeBackedEnum()
    {
        $manager = $this->managerWithDefault(ManagerDriverName::MyDriver);
        $driver = new stdClass;

        $manager->extend('my_driver', static fn (): stdClass => $driver);

        $this->assertSame($driver, $manager->driver());
        $this->assertSame($driver, $manager->driver('my_driver'));
        $this->assertSame(['my_driver' => $driver], $manager->getDrivers());
    }

    public function testDefaultDriverCanBeUnitEnum()
    {
        $manager = $this->managerWithDefault(ManagerUnitDriverName::MyDriver);
        $driver = new stdClass;

        $manager->extend('MyDriver', static fn (): stdClass => $driver);

        $this->assertSame($driver, $manager->driver());
        $this->assertSame(['MyDriver' => $driver], $manager->getDrivers());
    }

    public function testDefaultEnumDriverUsesCreateMethod()
    {
        $manager = $this->managerWithDefault(ManagerDriverName::MyDriver);

        $this->assertSame('created', $manager->driver());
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

            protected function createMyDriverDriver()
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
