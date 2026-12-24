<?php

namespace Illuminate\Tests\Container;

use Attribute;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use Illuminate\Container\EntryNotFoundException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Contracts\Container\SelfBuilding;
use Illuminate\Tests\Container\Fixtures\BindBeforeBindWhenInterface;
use Illuminate\Tests\Container\Fixtures\BindBeforeConcrete;
use Illuminate\Tests\Container\Fixtures\BindFallbackConcrete;
use Illuminate\Tests\Container\Fixtures\BindWhenAndBindInterface;
use Illuminate\Tests\Container\Fixtures\BindWhenCondition;
use Illuminate\Tests\Container\Fixtures\BindWhenConditionalConcrete;
use Illuminate\Tests\Container\Fixtures\BindWhenConditionalInterface;
use Illuminate\Tests\Container\Fixtures\BindWhenFallbackInterface;
use Illuminate\Tests\Container\Fixtures\BindWhenInterface;
use Illuminate\Tests\Container\Fixtures\BindWhenNoMatchInterface;
use Illuminate\Tests\Container\Fixtures\BindWhenSingletonConcrete;
use Illuminate\Tests\Container\Fixtures\BindWhenSingletonInterface;
use Illuminate\Tests\Container\Fixtures\BindWhenTrueConcrete;
use Illuminate\Tests\Container\Fixtures\BindWhenWinsConcrete;
use LogicException;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use ReflectionClass;
use ReflectionProperty;
use stdClass;
use TypeError;

use function in_array;

final class ContainerTest extends TestCase
{
    protected function setUp(): void
    {
        if (version_compare(PHP_VERSION, '8.5.0', '>=')) {
            require_once __DIR__.'/Fixtures/ContainerBindWhenFixtures.php';
        }
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function testContainerSingleton(): void
    {
        $container = Container::setInstance(new Container);

        $this->assertSame($container, Container::getInstance());

        Container::setInstance(null);

        $container2 = Container::getInstance();

        $this->assertInstanceOf(Container::class, $container2);
        $this->assertNotSame($container, $container2);
    }

    public function testClosureResolution(): void
    {
        $container = new Container;
        $container->bind('name', function (): string {
            return 'Taylor';
        });
        $this->assertSame('Taylor', $container->make('name'));
    }

    public function testAbstractCanBeBoundFromConcreteReturnType(): void
    {
        $container = new Container;
        $container->bind(function (): IContainerContractStub|ContainerImplementationStub {
            return new ContainerImplementationStub;
        });
        $container->singleton(function (): ContainerConcreteStub {
            return new ContainerConcreteStub;
        });

        $this->assertInstanceOf(
            IContainerContractStub::class,
            $container->make(IContainerContractStub::class)
        );

        $this->assertTrue($container->isShared(ContainerConcreteStub::class));
    }

    public function testBindIfDoesntRegisterIfServiceAlreadyRegistered(): void
    {
        $container = new Container;
        $container->bind('name', function (): string {
            return 'Taylor';
        });
        $container->bindIf('name', function (): string {
            return 'Dayle';
        });

        $this->assertSame('Taylor', $container->make('name'));
    }

    public function testBindIfDoesRegisterIfServiceNotRegisteredYet(): void
    {
        $container = new Container;
        $container->bind('surname', function (): string {
            return 'Taylor';
        });
        $container->bindIf('name', function (): string {
            return 'Dayle';
        });

        $this->assertSame('Dayle', $container->make('name'));
    }

    public function testSingletonIfDoesntRegisterIfBindingAlreadyRegistered(): void
    {
        $container = new Container;
        $container->singleton('class', function (): stdClass {
            return new stdClass;
        });
        $firstInstantiation = $container->make('class');
        $container->singletonIf('class', function (): ContainerConcreteStub {
            return new ContainerConcreteStub;
        });
        $secondInstantiation = $container->make('class');
        $this->assertSame($firstInstantiation, $secondInstantiation);
    }

    public function testSingletonIfDoesRegisterIfBindingNotRegisteredYet(): void
    {
        $container = new Container;
        $container->singleton('class', function (): stdClass {
            return new stdClass;
        });
        $container->singletonIf('otherClass', function (): ContainerConcreteStub {
            return new ContainerConcreteStub;
        });
        $firstInstantiation = $container->make('otherClass');
        $secondInstantiation = $container->make('otherClass');
        $this->assertSame($firstInstantiation, $secondInstantiation);
    }

    public function testSharedClosureResolution(): void
    {
        $container = new Container;
        $container->singleton('class', function (): stdClass {
            return new stdClass;
        });
        $firstInstantiation = $container->make('class');
        $secondInstantiation = $container->make('class');
        $this->assertSame($firstInstantiation, $secondInstantiation);
    }

    public function testScopedClosureResolution(): void
    {
        $container = new Container;
        $container->scoped('class', function (): stdClass {
            return new stdClass;
        });
        $firstInstantiation = $container->make('class');
        $secondInstantiation = $container->make('class');
        $this->assertSame($firstInstantiation, $secondInstantiation);
    }

    public function testScopedBindingsWithClosureReturnType(): void
    {
        $container = new Container;
        $container->scoped(fn (): stdClass => new stdClass);

        $first = $container->make(stdClass::class);
        $this->assertSame($first, $container->make(stdClass::class));

        $container->forgetScopedInstances();

        $this->assertNotSame($first, $container->make(stdClass::class));
    }

    public function testScopedIf(): void
    {
        $container = new Container;
        $container->scopedIf('class', function (): string {
            return 'foo';
        });
        $this->assertSame('foo', $container->make('class'));
        $container->scopedIf('class', function (): string {
            return 'bar';
        });
        $this->assertSame('foo', $container->make('class'));
        $this->assertNotSame('bar', $container->make('class'));
    }

    public function testScopedDoesNotRegisterDuplicateScopedInstances(): void
    {
        $container = new Container;
        $container->scoped('class', function (): stdClass {
            return new stdClass;
        });
        $container->scoped('class', function (): stdClass {
            return new stdClass;
        });

        $this->assertSame(['class'], (new ReflectionProperty($container, 'scopedInstances'))->getValue($container));
    }

    public function testScopedIfDoesNotRegisterDuplicateScopedInstancesWhenRebound(): void
    {
        $container = new Container;
        $container->scopedIf('class', function (): stdClass {
            return new stdClass;
        });

        unset($container['class']);

        $container->scopedIf('class', function (): stdClass {
            return new stdClass;
        });

        $this->assertSame(['class'], (new ReflectionProperty($container, 'scopedInstances'))->getValue($container));

        $container->forgetScopedInstances();

        $firstInstantiation = $container->make('class');
        $container->forgetScopedInstances();

        $this->assertNotSame($firstInstantiation, $container->make('class'));
    }

    public function testScopedClosureResets(): void
    {
        $container = new Container;
        $container->scoped('class', function (): stdClass {
            return new stdClass;
        });
        $firstInstantiation = $container->make('class');

        $container->forgetScopedInstances();

        $secondInstantiation = $container->make('class');
        $this->assertNotSame($firstInstantiation, $secondInstantiation);
    }

    public function testAutoConcreteResolution(): void
    {
        $container = new Container;
        $this->assertInstanceOf(ContainerConcreteStub::class, $container->make(ContainerConcreteStub::class));
    }

    public function testSharedConcreteResolution(): void
    {
        $container = new Container;
        $container->singleton(ContainerConcreteStub::class);

        $var1 = $container->make(ContainerConcreteStub::class);
        $var2 = $container->make(ContainerConcreteStub::class);
        $this->assertSame($var1, $var2);
    }

    public function testScopedConcreteResolutionResets(): void
    {
        $container = new Container;
        $container->scoped(ContainerConcreteStub::class);

        $var1 = $container->make(ContainerConcreteStub::class);

        $container->forgetScopedInstances();

        $var2 = $container->make(ContainerConcreteStub::class);

        $this->assertNotSame($var1, $var2);
    }

    public function testBindFailsLoudlyWithInvalidArgument(): void
    {
        $this->expectException(TypeError::class);
        $container = new Container;

        $concrete = new ContainerConcreteStub;
        $container->bind(ContainerConcreteStub::class, $concrete);
    }

    public function testAbstractToConcreteResolution(): void
    {
        $container = new Container;
        $container->bind(IContainerContractStub::class, ContainerImplementationStub::class);
        $class = $container->make(ContainerDependentStub::class);
        $this->assertInstanceOf(ContainerImplementationStub::class, $class->impl);
    }

    public function testNestedDependencyResolution(): void
    {
        $container = new Container;
        $container->bind(IContainerContractStub::class, ContainerImplementationStub::class);
        $class = $container->make(ContainerNestedDependentStub::class);
        $this->assertInstanceOf(ContainerDependentStub::class, $class->inner);
        $this->assertInstanceOf(ContainerImplementationStub::class, $class->inner->impl);
    }

    public function testContainerIsPassedToResolvers(): void
    {
        $container = new Container;
        $container->bind('something', function ($c) {
            return $c;
        });
        $c = $container->make('something');
        $this->assertSame($c, $container);
    }

    public function testArrayAccess(): void
    {
        $container = new Container;
        $this->assertArrayNotHasKey('something', $container);
        $container['something'] = function (): string {
            return 'foo';
        };
        $this->assertArrayHasKey('something', $container);
        $this->assertNotEmpty($container['something']);
        $this->assertSame('foo', $container['something']);
        unset($container['something']);
        $this->assertArrayNotHasKey('something', $container);

        //test offsetSet when it's not instanceof Closure
        $container = new Container;
        $container['something'] = 'text';
        $this->assertArrayHasKey('something', $container);
        $this->assertNotEmpty($container['something']);
        $this->assertSame('text', $container['something']);
        unset($container['something']);
        $this->assertArrayNotHasKey('something', $container);
    }

    public function testAliases(): void
    {
        $container = new Container;
        $container['foo'] = 'bar';
        $container->alias('foo', 'baz');
        $container->alias('baz', 'bat');
        $this->assertSame('bar', $container->make('foo'));
        $this->assertSame('bar', $container->make('baz'));
        $this->assertSame('bar', $container->make('bat'));
    }

    public function testAliasesWithArrayOfParameters(): void
    {
        $container = new Container;
        $container->bind('foo', function ($app, $config) {
            return $config;
        });
        $container->alias('foo', 'baz');
        $this->assertEquals([1, 2, 3], $container->make('baz', [1, 2, 3]));
    }

    public function testBindingsCanBeOverridden(): void
    {
        $container = new Container;
        $container['foo'] = 'bar';
        $container['foo'] = 'baz';
        $this->assertSame('baz', $container['foo']);
    }

    public function testBindingAnInstanceReturnsTheInstance(): void
    {
        $container = new Container;

        $bound = new stdClass;
        $resolved = $container->instance('foo', $bound);

        $this->assertSame($bound, $resolved);
    }

    public function testBindingAnInstanceAsShared(): void
    {
        $container = new Container;
        $bound = new stdClass;
        $container->instance('foo', $bound);
        $object = $container->make('foo');
        $this->assertSame($bound, $object);
    }

    public function testResolutionOfDefaultParameters(): void
    {
        $container = new Container;
        $instance = $container->make(ContainerDefaultValueStub::class);
        $this->assertInstanceOf(ContainerConcreteStub::class, $instance->stub);
        $this->assertSame('taylor', $instance->default);
    }

    public function testResolutionOfClassWithDefaultParameters(): void
    {
        $container = new Container;
        $instance = $container->make(ContainerClassWithDefaultValueStub::class);
        $this->assertInstanceOf(ContainerConcreteStub::class, $instance->noDefault);
        $this->assertNull($instance->default);

        $container->bind(ContainerConcreteStub::class, fn (): ContainerConcreteStub => new ContainerConcreteStub);
        $instance = $container->make(ContainerClassWithDefaultValueStub::class);
        $this->assertInstanceOf(ContainerConcreteStub::class, $instance->default);
    }

    public function testResolutionOfClassWithDefaultParametersAndContextualBindings(): void
    {
        $container = new Container;

        $container->when(ContainerClassWithDefaultValueStub::class)
            ->needs(ContainerConcreteStub::class)
            ->give(fn (): ContainerConcreteStub => new ContainerConcreteStub);
        $instance = $container->make(ContainerClassWithDefaultValueStub::class);
        $this->assertInstanceOf(ContainerConcreteStub::class, $instance->default);
    }

    public function testBound(): void
    {
        $container = new Container;
        $container->bind(ContainerConcreteStub::class, function (): void {
            //
        });
        $this->assertTrue($container->bound(ContainerConcreteStub::class));
        $this->assertFalse($container->bound(IContainerContractStub::class));

        $container = new Container;
        $container->bind(IContainerContractStub::class, ContainerConcreteStub::class);
        $this->assertTrue($container->bound(IContainerContractStub::class));
        $this->assertFalse($container->bound(ContainerConcreteStub::class));
    }

    public function testUnsetRemoveBoundInstances(): void
    {
        $container = new Container;
        $container->instance('object', new stdClass);
        unset($container['object']);

        $this->assertFalse($container->bound('object'));
    }

    public function testBoundInstanceAndAliasCheckViaArrayAccess(): void
    {
        $container = new Container;
        $container->instance('object', new stdClass);
        $container->alias('object', 'alias');

        $this->assertTrue(isset($container['object']));
        $this->assertTrue(isset($container['alias']));
    }

    public function testReboundListeners(): void
    {
        unset($_SERVER['__test.rebind']);

        $container = new Container;
        $container->bind('foo', function (): void {
            //
        });
        $container->rebinding('foo', function (): void {
            $_SERVER['__test.rebind'] = true;
        });
        $container->bind('foo', function (): void {
            //
        });

        $this->assertTrue($_SERVER['__test.rebind']);
    }

    public function testReboundListenersOnInstances(): void
    {
        unset($_SERVER['__test.rebind']);

        $container = new Container;
        $container->instance('foo', function (): void {
            //
        });
        $container->rebinding('foo', function (): void {
            $_SERVER['__test.rebind'] = true;
        });
        $container->instance('foo', function (): void {
            //
        });

        $this->assertTrue($_SERVER['__test.rebind']);
    }

    public function testReboundListenersOnInstancesOnlyFiresIfWasAlreadyBound(): void
    {
        $_SERVER['__test.rebind'] = false;

        $container = new Container;
        $container->rebinding('foo', function (): void {
            $_SERVER['__test.rebind'] = true;
        });
        $container->instance('foo', function (): void {
            //
        });

        $this->assertFalse($_SERVER['__test.rebind']);
    }

    public function testInternalClassWithDefaultParameters(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Unresolvable dependency resolving [Parameter #0 [ <required> $first ]] in class Illuminate\Tests\Container\ContainerMixedPrimitiveStub'));

        $container = new Container;
        $container->make(ContainerMixedPrimitiveStub::class, []);
    }

    public function testBindingResolutionExceptionMessage(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Target [Illuminate\Tests\Container\IContainerContractStub] is not instantiable.'));

        $container = new Container;
        $container->make(IContainerContractStub::class, []);
    }

    public function testBindingResolutionExceptionMessageIncludesBuildStack(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Target [Illuminate\Tests\Container\IContainerContractStub] is not instantiable while building [Illuminate\Tests\Container\ContainerDependentStub].'));

        $container = new Container;
        $container->make(ContainerDependentStub::class, []);
    }

    public function testBindingResolutionExceptionMessageWhenClassDoesNotExist(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Target class [Foo\Bar\Baz\DummyClass] does not exist.'));

        $container = new Container;
        $container->build('Foo\Bar\Baz\DummyClass');
    }

    public function testForgetInstanceForgetsInstance(): void
    {
        $container = new Container;
        $containerConcreteStub = new ContainerConcreteStub;
        $container->instance(ContainerConcreteStub::class, $containerConcreteStub);
        $this->assertTrue($container->isShared(ContainerConcreteStub::class));
        $container->forgetInstance(ContainerConcreteStub::class);
        $this->assertFalse($container->isShared(ContainerConcreteStub::class));
    }

    public function testForgetInstancesForgetsAllInstances(): void
    {
        $container = new Container;
        $containerConcreteStub1 = new ContainerConcreteStub;
        $containerConcreteStub2 = new ContainerConcreteStub;
        $containerConcreteStub3 = new ContainerConcreteStub;
        $container->instance('Instance1', $containerConcreteStub1);
        $container->instance('Instance2', $containerConcreteStub2);
        $container->instance('Instance3', $containerConcreteStub3);
        $this->assertTrue($container->isShared('Instance1'));
        $this->assertTrue($container->isShared('Instance2'));
        $this->assertTrue($container->isShared('Instance3'));
        $container->forgetInstances();
        $this->assertFalse($container->isShared('Instance1'));
        $this->assertFalse($container->isShared('Instance2'));
        $this->assertFalse($container->isShared('Instance3'));
    }

    public function testContainerFlushFlushesAllBindingsAliasesAndResolvedInstances(): void
    {
        $container = new Container;
        $container->bind('ConcreteStub', function (): ContainerConcreteStub {
            return new ContainerConcreteStub;
        }, true);
        $container->alias('ConcreteStub', 'ContainerConcreteStub');
        $container->make('ConcreteStub');
        $this->assertTrue($container->resolved('ConcreteStub'));
        $this->assertTrue($container->isAlias('ContainerConcreteStub'));
        $this->assertArrayHasKey('ConcreteStub', $container->getBindings());
        $this->assertTrue($container->isShared('ConcreteStub'));
        $container->flush();
        $this->assertFalse($container->resolved('ConcreteStub'));
        $this->assertFalse($container->isAlias('ContainerConcreteStub'));
        $this->assertEmpty($container->getBindings());
        $this->assertFalse($container->isShared('ConcreteStub'));
    }

    public function testResolvedResolvesAliasToBindingNameBeforeChecking(): void
    {
        $container = new Container;
        $container->bind('ConcreteStub', function (): ContainerConcreteStub {
            return new ContainerConcreteStub;
        }, true);
        $container->alias('ConcreteStub', 'foo');

        $this->assertFalse($container->resolved('ConcreteStub'));
        $this->assertFalse($container->resolved('foo'));

        $container->make('ConcreteStub');

        $this->assertTrue($container->resolved('ConcreteStub'));
        $this->assertTrue($container->resolved('foo'));
    }

    public function testGetAlias(): void
    {
        $container = new Container;
        $container->alias('ConcreteStub', 'foo');
        $this->assertSame('ConcreteStub', $container->getAlias('foo'));
    }

    public function testCurrentlyResolving(): void
    {
        $container = new Container;

        $container->afterResolvingAttribute(ContainerCurrentResolvingAttribute::class, function ($attr, $instance, $container): void {
            $this->assertEquals(ContainerCurrentResolvingConcrete::class, $container->currentlyResolving());
        });

        $container->when(ContainerCurrentResolvingConcrete::class)
            ->needs('$currentlyResolving')
            ->give(fn ($container) => $container->currentlyResolving());

        $resolved = $container->make(ContainerCurrentResolvingConcrete::class);

        $this->assertEquals(ContainerCurrentResolvingConcrete::class, $resolved->currentlyResolving);
    }

    public function testGetAliasRecursive(): void
    {
        $container = new Container;
        $container->alias('ConcreteStub', 'foo');
        $container->alias('foo', 'bar');
        $container->alias('bar', 'baz');
        $this->assertSame('ConcreteStub', $container->getAlias('baz'));
        $this->assertTrue($container->isAlias('baz'));
        $this->assertTrue($container->isAlias('bar'));
        $this->assertTrue($container->isAlias('foo'));
    }

    public function testItThrowsExceptionWhenAbstractIsSameAsAlias(): void
    {
        $this->expectExceptionObject(new LogicException('[name] is aliased to itself.'));

        $container = new Container;
        $container->alias('name', 'name');
    }

    public function testItThrowsExceptionOnCircularAliasReference(): void
    {
        $this->expectExceptionObject(new LogicException('Circular alias reference for [a].'));

        $container = new Container;
        $container->alias('a', 'b');
        $container->alias('b', 'a');

        $container->getAlias('a');
    }

    public function testItThrowsExceptionOnIndirectCircularAliasReference(): void
    {
        $this->expectExceptionObject(new LogicException('Circular alias reference for [a].'));

        $container = new Container;
        $container->alias('a', 'b');
        $container->alias('b', 'c');
        $container->alias('c', 'a');

        $container->getAlias('a');
    }

    public function testContainerGetFactory(): void
    {
        $container = new Container;
        $container->bind('name', function (): string {
            return 'Taylor';
        });

        $factory = $container->factory('name');
        $this->assertEquals($container->make('name'), $factory());
    }

    public function testMakeWithMethodIsAnAliasForMakeMethod(): void
    {
        $mock = $this->getMockBuilder(Container::class)
            ->onlyMethods(['make'])
            ->getMock();

        $mock->expects($this->once())
            ->method('make')
            ->with(ContainerDefaultValueStub::class, ['default' => 'laurence'])
            ->willReturn(new stdClass);

        $result = $mock->makeWith(ContainerDefaultValueStub::class, ['default' => 'laurence']);

        $this->assertInstanceOf(stdClass::class, $result);
    }

    public function testResolvingWithArrayOfParameters(): void
    {
        $container = new Container;
        $instance = $container->make(ContainerDefaultValueStub::class, ['default' => 'adam']);
        $this->assertSame('adam', $instance->default);

        $instance = $container->make(ContainerDefaultValueStub::class);
        $this->assertSame('taylor', $instance->default);

        $container->bind('foo', function ($app, $config) {
            return $config;
        });

        $this->assertEquals([1, 2, 3], $container->make('foo', [1, 2, 3]));
    }

    public function testResolvingWithArrayOfMixedParameters(): void
    {
        $container = new Container;
        $instance = $container->make(ContainerMixedPrimitiveStub::class, ['first' => 1, 'last' => 2, 'third' => 3]);
        $this->assertSame(1, $instance->first);
        $this->assertInstanceOf(ContainerConcreteStub::class, $instance->stub);
        $this->assertSame(2, $instance->last);
        $this->assertFalse(isset($instance->third));
    }

    public function testResolvingWithUsingAnInterface(): void
    {
        $container = new Container;
        $container->bind(IContainerContractStub::class, ContainerInjectVariableStubWithInterfaceImplementation::class);
        $instance = $container->make(IContainerContractStub::class, ['something' => 'laurence']);
        $this->assertSame('laurence', $instance->something);
    }

    public function testNestedParameterOverride(): void
    {
        $container = new Container;
        $container->bind('foo', function ($app, $config) {
            return $app->make('bar', ['name' => 'Taylor']);
        });
        $container->bind('bar', function ($app, $config) {
            return $config;
        });

        $this->assertEquals(['name' => 'Taylor'], $container->make('foo', ['something']));
    }

    public function testNestedParametersAreResetForFreshMake(): void
    {
        $container = new Container;

        $container->bind('foo', function ($app, $config) {
            return $app->make('bar');
        });

        $container->bind('bar', function ($app, $config) {
            return $config;
        });

        $this->assertSame([], $container->make('foo', ['something']));
    }

    public function testSingletonBindingsNotRespectedWithMakeParameters(): void
    {
        $container = new Container;

        $container->singleton('foo', function ($app, $config) {
            return $config;
        });

        $this->assertEquals(['name' => 'taylor'], $container->make('foo', ['name' => 'taylor']));
        $this->assertEquals(['name' => 'abigail'], $container->make('foo', ['name' => 'abigail']));
    }

    public function testCanBuildWithoutParameterStackWithNoConstructors(): void
    {
        $container = new Container;
        $this->assertInstanceOf(ContainerConcreteStub::class, $container->build(ContainerConcreteStub::class));
    }

    public function testCanBuildWithoutParameterStackWithConstructors(): void
    {
        $container = new Container;
        $container->bind(IContainerContractStub::class, ContainerImplementationStub::class);
        $this->assertInstanceOf(ContainerDependentStub::class, $container->build(ContainerDependentStub::class));
    }

    public function testContainerKnowsEntry(): void
    {
        $container = new Container;
        $container->bind(IContainerContractStub::class, ContainerImplementationStub::class);
        $this->assertTrue($container->has(IContainerContractStub::class));
    }

    public function testContainerCanBindAnyWord(): void
    {
        $container = new Container;
        $container->bind('Taylor', stdClass::class);
        $this->assertInstanceOf(stdClass::class, $container->get('Taylor'));
    }

    public function testContainerCanDynamicallySetService(): void
    {
        $container = new Container;
        $this->assertArrayNotHasKey('name', $container);
        $container['name'] = 'Taylor';
        $this->assertArrayHasKey('name', $container);
        $this->assertSame('Taylor', $container['name']);
    }

    public function testUnknownEntryThrowsException(): void
    {
        $this->expectException(EntryNotFoundException::class);

        $container = new Container;
        $container->get('Taylor');
    }

    public function testBoundEntriesThrowsContainerExceptionWhenNotResolvable(): void
    {
        $this->expectException(ContainerExceptionInterface::class);

        $container = new Container;
        $container->bind('Taylor', IContainerContractStub::class);

        $container->get('Taylor');
    }

    public function testContainerCanResolveClasses(): void
    {
        $container = new Container;
        $class = $container->get(ContainerConcreteStub::class);

        $this->assertInstanceOf(ContainerConcreteStub::class, $class);
    }

    public function testMethodLevelContextualBinding(): void
    {
        $container = new Container;

        $container->bind(IContainerContractStub::class, ContainerImplementationStubTwo::class);

        $container->when(ContainerContextualBindingCallTarget::class)
            ->needs(IContainerContractStub::class)
            ->give(ContainerImplementationStub::class);

        $result = $container->call([new ContainerContextualBindingCallTarget, 'work']);

        $this->assertInstanceOf(ContainerImplementationStub::class, $result);
    }

    public function testContainerSingletonAttribute(): void
    {
        $container = new Container;
        $firstInstantiation = $container->get(ContainerSingletonAttribute::class);

        $secondInstantiation = $container->get(ContainerSingletonAttribute::class);

        $this->assertSame($firstInstantiation, $secondInstantiation);
    }

    public function testContainerScopedAttribute(): void
    {
        $container = new Container;
        $firstInstantiation = $container->get(ContainerScopedAttribute::class);
        $secondInstantiation = $container->get(ContainerScopedAttribute::class);

        $this->assertSame($firstInstantiation, $secondInstantiation);

        $container->forgetScopedInstances();

        $thirdInstantiation = $container->get(ContainerScopedAttribute::class);
        $this->assertNotSame($firstInstantiation, $thirdInstantiation);
    }

    public function testSingletonAndScopedAttributesApplyToEachContainer(): void
    {
        $container = new Container;
        $clone = clone $container;

        foreach ([ContainerSingletonAttribute::class, ContainerScopedAttribute::class] as $class) {
            $this->assertSame($container->make($class), $container->make($class));
            $this->assertSame($clone->make($class), $clone->make($class));
            $this->assertNotSame($container->make($class), $clone->make($class));
        }

        $scoped = $clone->make(ContainerScopedAttribute::class);
        $clone->forgetScopedInstances();
        $this->assertNotSame($scoped, $clone->make(ContainerScopedAttribute::class));
    }

    public function testBindInterfaceToSingleton(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($arr): bool => true);
        $firstInstantiation = $container->get(ContainerBindSingletonTestInterface::class);
        $secondInstantiation = $container->get(ContainerBindSingletonTestInterface::class);

        $this->assertSame($firstInstantiation, $secondInstantiation);
    }

    public function testBindInterfaceToScoped(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($arr): bool => $arr === ['test']);
        $firstInstantiation = $container->get(ContainerBindScopedTestInterface::class);
        $secondInstantiation = $container->get(ContainerBindScopedTestInterface::class);

        $this->assertSame($firstInstantiation, $secondInstantiation);

        // With a different environment
        $container->resolveEnvironmentUsing(fn ($arr): bool => $arr === ['test2']);
        $thirdInstantiation = $container->get(ContainerBindScopedTestInterface::class);
        $this->assertSame($firstInstantiation, $thirdInstantiation);

        $container->forgetScopedInstances();

        $thirdInstantiation = $container->get(ContainerBindScopedTestInterface::class);
        $this->assertNotSame($firstInstantiation, $thirdInstantiation);
    }

    public function testWildcardBindingButNoEnvironmentResolveSetThrowsBindingResolutionException(): void
    {
        $this->expectException(BindingResolutionException::class);
        $container = new Container;

        $container->make(WildcardOnlyInterface::class);
    }

    public function testBindAttributeIsRecheckedAfterEnvironmentResolverIsSet(): void
    {
        $container = new Container;

        try {
            $container->make(WildcardOnlyInterface::class);

            $this->fail('Expected binding resolution to fail without an environment resolver.');
        } catch (BindingResolutionException) {
            // Continue after the expected first resolution failure.
        }

        $container->resolveEnvironmentUsing(fn (): bool => true);

        $this->assertInstanceOf(WildcardConcrete::class, $container->make(WildcardOnlyInterface::class));
    }

    public function testClassesWithoutBindingAttributesAreNotInspectedAgainByOtherContainers(): void
    {
        ContainerRecordingAttributeInspections::forgetBindingAttributeCheck(ContainerWithoutAttributesStub::class);

        $container = new ContainerRecordingAttributeInspections;
        $container->make(ContainerWithoutAttributesStub::class);
        $this->assertSame([ContainerWithoutAttributesStub::class], $container->inspected);

        $container = new ContainerRecordingAttributeInspections;
        $this->assertInstanceOf(ContainerWithoutAttributesStub::class, $container->make(ContainerWithoutAttributesStub::class));
        $this->assertSame([], $container->inspected);
    }

    public function testUnmatchedBindAttributeIsRecheckedByOtherContainers(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn (): bool => false);

        try {
            $container->make(ProdEnvOnlyInterface::class);

            $this->fail('Expected binding resolution to fail when no environment matches.');
        } catch (BindingResolutionException) {
            // Continue after the expected resolution failure.
        }

        $container = new Container;
        $container->resolveEnvironmentUsing(fn (): bool => true);

        $this->assertInstanceOf(ProdConcrete::class, $container->make(ProdEnvOnlyInterface::class));
    }

    public function testChecksForMoreSpecificEnvironmentBeforeFallingBackToDefault(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($env): bool => in_array('prod', $env));

        $instance = $container->make(WildcardAndProdInterface::class);

        $this->assertInstanceOf(ProdConcrete::class, $instance);
        $container->flush();
        $container->resolveEnvironmentUsing(fn ($env): bool => in_array('some_string', $env));
        $instance = $container->make(WildcardAndProdInterface::class);
        $this->assertInstanceOf(FallbackConcrete::class, $instance);
    }

    public function testCanPassAStringForEnvironmentEnvironment(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($env): bool => in_array('cli', $env));

        $instance = $container->make(CliOnlyInterface::class);

        $this->assertInstanceOf(CliConcrete::class, $instance);
    }

    public function testAnEmptyEnvironmentListThrowsAnException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $container = new Container;
        $container->resolveEnvironmentUsing(fn (): bool => true);
        $container->make(EmptyEnvInterface::class);
    }

    public function testContainerBindingsTakePrecedence(): void
    {
        $container = new Container;
        $container->bind(OverrideInterface::class, AltConcrete::class);

        $instance = $container->make(OverrideInterface::class);

        $this->assertInstanceOf(AltConcrete::class, $instance);
    }

    public function testFlushResetsEnvironmentResolverAndCheckedBindings(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($environments): bool => in_array('prod', $environments));

        $first = $container->make(MultiEnvInterface::class);
        $this->assertInstanceOf(ProdConcrete::class, $first);

        $container->flush();
        $container->resolveEnvironmentUsing(fn (array $environments): bool => in_array('dev', $environments));

        $second = $container->make(MultiEnvInterface::class);
        $this->assertInstanceOf(DevConcrete::class, $second);
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindWhenBindsFirstConditionThatPasses(): void
    {
        $container = new Container;

        $instance = $container->make(BindWhenInterface::class);

        $this->assertInstanceOf(BindWhenTrueConcrete::class, $instance);
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindWhenSingletonAttribute(): void
    {
        $container = new Container;

        $first = $container->make(BindWhenSingletonInterface::class);
        $second = $container->make(BindWhenSingletonInterface::class);

        $this->assertInstanceOf(BindWhenSingletonConcrete::class, $first);
        $this->assertSame($first, $second);
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindWhenThrowsWhenNoConditionPasses(): void
    {
        $this->expectException(BindingResolutionException::class);

        $container = new Container;
        $container->make(BindWhenNoMatchInterface::class);
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindWhenIsReevaluatedAfterAnInitialMiss(): void
    {
        $container = new Container;

        try {
            $container->make(BindWhenConditionalInterface::class);

            $this->fail('Expected binding resolution to fail when the BindWhen condition does not match.');
        } catch (BindingResolutionException) {
            // Continue after the expected first resolution failure.
        }

        $container->instance(BindWhenCondition::class, new BindWhenCondition);

        $this->assertInstanceOf(BindWhenConditionalConcrete::class, $container->make(BindWhenConditionalInterface::class));
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindWhenTakesPrecedenceOverBind(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn (): bool => true);

        $instance = $container->make(BindWhenAndBindInterface::class);

        $this->assertInstanceOf(BindWhenWinsConcrete::class, $instance);
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindWhenFallsThroughToBind(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn (): bool => true);

        $instance = $container->make(BindWhenFallbackInterface::class);

        $this->assertInstanceOf(BindFallbackConcrete::class, $instance);
    }

    #[RequiresPhp('>= 8.5.0')]
    public function testBindAndBindWhenResolveInDeclarationOrder(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($environments): bool => in_array('foobar', (array) $environments));

        $instance = $container->make(BindBeforeBindWhenInterface::class);

        $this->assertInstanceOf(BindBeforeConcrete::class, $instance);
    }

    public function testNoMatchingEnvironmentAndNoWildcardThrowsBindingResolutionException(): void
    {
        $this->expectException(BindingResolutionException::class);

        $container = new Container;
        $container->resolveEnvironmentUsing(fn (): bool => false);

        $container->make(ProdEnvOnlyInterface::class);
    }

    public function testScopedSingletonWithBind(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($environments): bool => true);

        $original = $container->make(IsScoped::class);
        $new = $container->make(IsScoped::class);

        $this->assertSame($original, $new);
        $container->forgetScopedInstances();
        $this->assertNotSame($original, $container->make(IsScoped::class));
    }

    public function testSingletonWithBind(): void
    {
        $container = new Container;
        $container->resolveEnvironmentUsing(fn ($environments): bool => true);

        $original = $container->make(IsSingleton::class);
        $new = $container->make(IsSingleton::class);

        $this->assertSame($original, $new);
    }

    public function testWithFactoryHasDependency(): void
    {
        $container = new Container;
        $_SERVER['__withFactory.email'] = 'taylor@laravel.com';
        $_SERVER['__withFactory.userId'] = 999;

        $container->bind(RequestDtoDependencyContract::class, RequestDtoDependency::class);
        $r = $container->make(RequestDto::class);

        $this->assertInstanceOf(RequestDto::class, $r);
        $this->assertEquals(999, $r->userId);
        $this->assertSame('taylor@laravel.com', $r->email);
    }

    // public function testContainerCanCatchCircularDependency()
    // {
    //     $this->expectException(\Illuminate\Contracts\Container\CircularDependencyException::class);

    //     $container = new Container;
    //     $container->get(CircularAStub::class);
    // }
}

class CircularAStub
{
    public function __construct()
    {
        //
    }
}

class CircularBStub
{
    public function __construct()
    {
        //
    }
}

class CircularCStub
{
    public function __construct()
    {
        //
    }
}

class ContainerConcreteStub
{
    //
}

interface IContainerContractStub
{
    //
}

class ContainerImplementationStub implements IContainerContractStub
{
    //
}

class ContainerImplementationStubTwo implements IContainerContractStub
{
    //
}

class ContainerDependentStub
{
    /**
     * @var \Illuminate\Tests\Container\IContainerContractStub
     */
    public $impl;

    public function __construct(IContainerContractStub $impl)
    {
        $this->impl = $impl;
    }
}

class ContainerNestedDependentStub
{
    /**
     * @var ContainerDependentStub
     */
    public $inner;

    public function __construct(ContainerDependentStub $inner)
    {
        $this->inner = $inner;
    }
}

class ContainerDefaultValueStub
{
    /**
     * @var ContainerConcreteStub
     */
    public $stub;

    public function __construct(ContainerConcreteStub $stub, public $default = 'taylor')
    {
        $this->stub = $stub;
    }
}

class ContainerClassWithDefaultValueStub
{
    public function __construct(
        public ?ContainerConcreteStub $noDefault,
        public ?ContainerConcreteStub $default = null,
    ) {
    }
}

class ContainerMixedPrimitiveStub
{
    public $first;
    public $last;
    /**
     * @var ContainerConcreteStub
     */
    public $stub;

    public function __construct($first, ContainerConcreteStub $stub, $last)
    {
        $this->stub = $stub;
        $this->last = $last;
        $this->first = $first;
    }
}

class ContainerInjectVariableStub
{
    public function __construct(
        ContainerConcreteStub $concrete,
        public $something,
    ) {
    }
}

class ContainerInjectVariableStubWithInterfaceImplementation implements IContainerContractStub
{
    public function __construct(
        ContainerConcreteStub $concrete,
        public $something,
    ) {
    }
}

class ContainerContextualBindingCallTarget
{
    public function __construct()
    {
    }

    public function work(IContainerContractStub $stub): \Illuminate\Tests\Container\IContainerContractStub
    {
        return $stub;
    }
}

#[Attribute(Attribute::TARGET_PARAMETER)]
class ContainerCurrentResolvingAttribute implements ContextualAttribute
{
    public function resolve()
    {
    }
}

class ContainerCurrentResolvingConcrete
{
    /**
     * @var string
     */
    public $currentlyResolving;

    public function __construct(
        #[ContainerCurrentResolvingAttribute]
        string $currentlyResolving
    ) {
        $this->currentlyResolving = $currentlyResolving;
    }
}

class ContainerWithoutAttributesStub
{
}

class ContainerRecordingAttributeInspections extends Container
{
    public array $inspected = [];

    public static function forgetBindingAttributeCheck(string $class): void
    {
        unset(static::$withoutBindingAttributes[$class]);
    }

    protected function resolveConcreteFromAttributes(ReflectionClass $reflected)
    {
        $this->inspected[] = $reflected->getName();

        return parent::resolveConcreteFromAttributes($reflected);
    }
}

#[Singleton]
class ContainerSingletonAttribute
{
}

#[Scoped]
class ContainerScopedAttribute
{
}

#[Bind(ContainerSingletonAttribute::class, environments: ['foo', ContainerTestEnvironments::Bar])]
interface ContainerBindSingletonTestInterface
{
}

enum ContainerTestEnvironments: string
{
    case Bar = 'bar';
}

#[Bind(ContainerScopedAttribute::class, environments: ['test'])]
#[Bind(ContainerScopedAttribute::class, environments: ['test2'])]
interface ContainerBindScopedTestInterface
{
}

#[Bind(WildcardConcrete::class)]
interface WildcardOnlyInterface
{
}

class WildcardConcrete implements WildcardOnlyInterface
{
}

// The order of these attributes matters because we want to ensure we only fallback to '*' when there's no more specific environment.
#[Bind(FallbackConcrete::class)]
#[Bind(ProdConcrete::class, environments: 'prod')]
interface WildcardAndProdInterface
{
}

class FallbackConcrete implements WildcardAndProdInterface
{
}
class ProdConcrete implements WildcardAndProdInterface
{
}

#[Bind(CliConcrete::class, environments: 'cli')]
interface CliOnlyInterface
{
}

class CliConcrete implements CliOnlyInterface
{
}

#[Bind(BadConcrete::class, environments: [])]
interface EmptyEnvInterface
{
}

class BadConcrete implements EmptyEnvInterface
{
}

#[Bind(ProdConcrete::class, environments: 'prod')]
interface ProdEnvOnlyInterface
{
}

#[Bind(ProdConcrete::class, environments: 'prod')]
#[Bind(DevConcrete::class, environments: 'dev')]
interface MultiEnvInterface
{
}

class DevConcrete implements MultiEnvInterface
{
}

#[Bind(OriginalConcrete::class)]
interface OverrideInterface
{
}

class OriginalConcrete implements OverrideInterface
{
}

class AltConcrete implements OverrideInterface
{
}

#[Bind(IsScopedConcrete::class)]
#[Scoped]
interface IsScoped
{
}

class IsScopedConcrete implements IsScoped
{
}

#[Bind(IsScopedConcrete::class)]
#[Singleton]
interface IsSingleton
{
}

class RequestDto implements SelfBuilding
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
    ) {
    }

    public static function newInstance(RequestDtoDependencyContract $dependency): self
    {
        return new self(
            $dependency->userId,
            $_SERVER['__withFactory.email'],
        );
    }
}

interface RequestDtoDependencyContract
{
}

class RequestDtoDependency implements RequestDtoDependencyContract
{
    public int $userId;

    public function __construct()
    {
        $this->userId = $_SERVER['__withFactory.userId'];
    }
}
