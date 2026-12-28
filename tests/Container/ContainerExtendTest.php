<?php

namespace Illuminate\Tests\Container;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ContainerExtendTest extends TestCase
{
    public function testExtendedBindings(): void
    {
        $container = new Container;
        $container['foo'] = 'foo';
        $container->extend('foo', function ($old, $container): string {
            return $old.'bar';
        });

        $this->assertSame('foobar', $container->make('foo'));

        $container = new Container;

        $container->singleton('foo', function (): object {
            return (object) ['name' => 'taylor'];
        });
        $container->extend('foo', function ($old, $container) {
            $old->age = 26;

            return $old;
        });

        $result = $container->make('foo');

        $this->assertSame('taylor', $result->name);
        $this->assertEquals(26, $result->age);
        $this->assertSame($result, $container->make('foo'));
    }

    public function testExtendInstancesArePreserved(): void
    {
        $container = new Container;
        $container->bind('foo', function (): stdClass {
            $obj = new stdClass;
            $obj->foo = 'bar';

            return $obj;
        });

        $obj = new stdClass;
        $obj->foo = 'foo';
        $container->instance('foo', $obj);
        $container->extend('foo', function ($obj, $container) {
            $obj->bar = 'baz';

            return $obj;
        });
        $container->extend('foo', function ($obj, $container) {
            $obj->baz = 'foo';

            return $obj;
        });

        $this->assertSame('foo', $container->make('foo')->foo);
        $this->assertSame('baz', $container->make('foo')->bar);
        $this->assertSame('foo', $container->make('foo')->baz);
    }

    public function testExtendersRegisteredByTheConstructorAreApplied(): void
    {
        $container = Container::setInstance(new Container);

        try {
            $this->assertInstanceOf(stdClass::class, $container->make(ContainerExtendsItselfStub::class));
        } finally {
            Container::setInstance(null);
        }
    }

    public function testExtendIsLazyInitialized(): void
    {
        ContainerLazyExtendStub::$initialized = false;

        $container = new Container;
        $container->bind(ContainerLazyExtendStub::class);
        $container->extend(ContainerLazyExtendStub::class, function ($obj, $container) {
            $obj->init();

            return $obj;
        });
        $this->assertFalse(ContainerLazyExtendStub::$initialized);
        $container->make(ContainerLazyExtendStub::class);
        $this->assertTrue(ContainerLazyExtendStub::$initialized);
    }

    public function testExtendCanBeCalledBeforeBind(): void
    {
        $container = new Container;
        $container->extend('foo', function ($old, $container): string {
            return $old.'bar';
        });
        $container['foo'] = 'foo';

        $this->assertSame('foobar', $container->make('foo'));
    }

    public function testExtendInstanceRebindingCallback(): void
    {
        $_SERVER['_test_rebind'] = false;

        $container = new Container;
        $container->rebinding('foo', function (): void {
            $_SERVER['_test_rebind'] = true;
        });

        $obj = new stdClass;
        $container->instance('foo', $obj);

        $container->extend('foo', function ($obj, $container) {
            return $obj;
        });

        $this->assertTrue($_SERVER['_test_rebind']);
    }

    public function testExtendBindRebindingCallback(): void
    {
        $_SERVER['_test_rebind'] = false;

        $container = new Container;
        $container->rebinding('foo', function (): void {
            $_SERVER['_test_rebind'] = true;
        });
        $container->bind('foo', function (): stdClass {
            return new stdClass;
        });

        $this->assertFalse($_SERVER['_test_rebind']);

        $container->make('foo');

        $container->extend('foo', function ($obj, $container) {
            return $obj;
        });

        $this->assertTrue($_SERVER['_test_rebind']);
    }

    public function testExtensionWorksOnAliasedBindings(): void
    {
        $container = new Container;
        $container->singleton('something', function (): string {
            return 'some value';
        });
        $container->alias('something', 'something-alias');
        $container->extend('something-alias', function ($value): string {
            return $value.' extended';
        });

        $this->assertSame('some value extended', $container->make('something'));
    }

    public function testMultipleExtends(): void
    {
        $container = new Container;
        $container['foo'] = 'foo';
        $container->extend('foo', function ($old, $container): string {
            return $old.'bar';
        });
        $container->extend('foo', function ($old, $container): string {
            return $old.'baz';
        });

        $this->assertSame('foobarbaz', $container->make('foo'));
    }

    public function testUnsetExtend(): void
    {
        $container = new Container;
        $container->bind('foo', function (): stdClass {
            $obj = new stdClass;
            $obj->foo = 'bar';

            return $obj;
        });

        $container->extend('foo', function ($obj, $container) {
            $obj->bar = 'baz';

            return $obj;
        });

        unset($container['foo']);
        $container->forgetExtenders('foo');

        $container->bind('foo', function (): string {
            return 'foo';
        });

        $this->assertSame('foo', $container->make('foo'));
    }

    public function testExtendContextualBinding(): void
    {
        $container = new Container();
        $container->when(ContainerExtendConsumesInterfaceStub::class)
            ->needs(ContainerExtendInterfaceStub::class)
            ->give(fn (): ContainerExtendInterfaceImplementationStub => new ContainerExtendInterfaceImplementationStub('foo'));

        $container->extend(ContainerExtendInterfaceStub::class, function ($instance): ContainerExtendInterfaceImplementationStub {
            $this->assertInstanceOf(ContainerExtendInterfaceImplementationStub::class, $instance);
            $this->assertSame('foo', $instance->value);

            return new ContainerExtendInterfaceImplementationStub('bar');
        });

        $this->assertSame('bar', $container->make(ContainerExtendConsumesInterfaceStub::class)->stub->value);
    }

    // https://github.com/laravel/framework/issues/53501
    public function testExtendContextualBindingAfterResolution(): void
    {
        $container = new Container();
        $container->when(ContainerExtendConsumesInterfaceStub::class)
            ->needs(ContainerExtendInterfaceStub::class)
            ->give(fn (): ContainerExtendInterfaceImplementationStub => new ContainerExtendInterfaceImplementationStub('foo'));

        $container->make(ContainerExtendConsumesInterfaceStub::class);

        $container->extend(ContainerExtendInterfaceStub::class, function ($instance): ContainerExtendInterfaceImplementationStub {
            $this->assertInstanceOf(ContainerExtendInterfaceImplementationStub::class, $instance);
            $this->assertSame('foo', $instance->value);

            return new ContainerExtendInterfaceImplementationStub('bar');
        });

        $this->assertSame('bar', $container->make(ContainerExtendConsumesInterfaceStub::class)->stub->value);
    }
}

class ContainerExtendsItselfStub
{
    public function __construct()
    {
        Container::getInstance()->extend(self::class, fn () => new stdClass);
    }
}

class ContainerLazyExtendStub
{
    public static $initialized = false;

    public function init(): void
    {
        static::$initialized = true;
    }
}

interface ContainerExtendInterfaceStub
{
}

class ContainerExtendInterfaceImplementationStub implements ContainerExtendInterfaceStub
{
    public function __construct(
        public string $value,
    ) {
    }
}

class ContainerExtendConsumesInterfaceStub
{
    public function __construct(
        public ContainerExtendInterfaceStub $stub,
    ) {
    }
}
