<?php

namespace Illuminate\Tests\Container;

use Closure;
use Error;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\BindingResolutionException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

use function func_get_args;

final class ContainerCallTest extends TestCase
{
    public function testCallWithAtSignBasedClassReferencesWithoutMethodThrowsException(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Call to undefined function ContainerTestCallStub()');

        $container = new Container;
        $container->call('ContainerTestCallStub');
    }

    public function testCallWithAtSignBasedClassReferences(): void
    {
        $container = new Container;
        $result = $container->call(ContainerTestCallStub::class.'@work', ['foo', 'bar']);
        $this->assertEquals(['foo', 'bar'], $result);

        $container = new Container;
        $result = $container->call(ContainerTestCallStub::class.'@inject');
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('taylor', $result[1]);

        $container = new Container;
        $result = $container->call(ContainerTestCallStub::class.'@inject', ['default' => 'foo']);
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('foo', $result[1]);

        $container = new Container;
        $result = $container->call(ContainerTestCallStub::class, ['foo', 'bar'], 'work');
        $this->assertEquals(['foo', 'bar'], $result);
    }

    public function testCallWithCallableArray(): void
    {
        $container = new Container;
        $stub = new ContainerTestCallStub;
        $result = $container->call([$stub, 'work'], ['foo', 'bar']);
        $this->assertEquals(['foo', 'bar'], $result);
    }

    public function testCallWithStaticMethodNameString(): void
    {
        $container = new Container;
        $result = $container->call(ContainerStaticMethodStub::class.'::inject');
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('taylor', $result[1]);
    }

    public function testCallWithGlobalMethodName(): void
    {
        $container = new Container;
        $result = $container->call('Illuminate\Tests\Container\containerTestInject');
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('taylor', $result[1]);
    }

    public function testCallWithBoundMethod(): void
    {
        $container = new Container;
        $container->bindMethod(ContainerTestCallStub::class.'@unresolvable', function ($stub) {
            return $stub->unresolvable('foo', 'bar');
        });
        $result = $container->call(ContainerTestCallStub::class.'@unresolvable');
        $this->assertEquals(['foo', 'bar'], $result);

        $container = new Container;
        $container->bindMethod(ContainerTestCallStub::class.'@unresolvable', function ($stub) {
            return $stub->unresolvable('foo', 'bar');
        });
        $result = $container->call([new ContainerTestCallStub, 'unresolvable']);
        $this->assertEquals(['foo', 'bar'], $result);

        $container = new Container;
        $result = $container->call([new ContainerTestCallStub, 'inject'], ['_stub' => 'foo', 'default' => 'bar']);
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('bar', $result[1]);

        $container = new Container;
        $result = $container->call([new ContainerTestCallStub, 'inject'], ['_stub' => 'foo']);
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('taylor', $result[1]);
    }

    public function testBindMethodAcceptsAnArray(): void
    {
        $container = new Container;
        $container->bindMethod([ContainerTestCallStub::class, 'unresolvable'], function ($stub) {
            return $stub->unresolvable('foo', 'bar');
        });
        $result = $container->call(ContainerTestCallStub::class.'@unresolvable');
        $this->assertEquals(['foo', 'bar'], $result);

        $container = new Container;
        $container->bindMethod([ContainerTestCallStub::class, 'unresolvable'], function ($stub) {
            return $stub->unresolvable('foo', 'bar');
        });
        $result = $container->call([new ContainerTestCallStub, 'unresolvable']);
        $this->assertEquals(['foo', 'bar'], $result);
    }

    public function testClosureCallWithInjectedDependency(): void
    {
        $container = new Container;
        $resolved = $container->call(function (ContainerCallConcreteStub $stub): ContainerCallConcreteStub {
            return $stub;
        }, ['foo' => 'bar']);

        $this->assertInstanceOf(ContainerCallConcreteStub::class, $resolved);

        $given = new ContainerCallConcreteStub;
        $resolved = $container->call(function (ContainerCallConcreteStub $stub): ContainerCallConcreteStub {
            return $stub;
        }, ['foo' => 'bar', 'stub' => $given]);

        $this->assertSame($given, $resolved);
    }

    public function testCallWithDependencies(): void
    {
        $container = new Container;
        $result = $container->call(function (stdClass $foo, $bar = []): array {
            return func_get_args();
        });

        $this->assertInstanceOf(stdClass::class, $result[0]);
        $this->assertSame([], $result[1]);

        $result = $container->call(function (stdClass $foo, $bar = []): array {
            return func_get_args();
        }, ['bar' => 'taylor']);

        $this->assertInstanceOf(stdClass::class, $result[0]);
        $this->assertSame('taylor', $result[1]);

        $stub = new ContainerCallConcreteStub;
        $result = $container->call(function (stdClass $foo, ContainerCallConcreteStub $bar): array {
            return func_get_args();
        }, [ContainerCallConcreteStub::class => $stub]);

        $this->assertInstanceOf(stdClass::class, $result[0]);
        $this->assertSame($stub, $result[1]);

        // Wrap a function...
        $result = $container->wrap(function (stdClass $foo, $bar = []): array {
            return func_get_args();
        }, ['bar' => 'taylor']);

        $this->assertInstanceOf(Closure::class, $result);
        $result = $result();

        $this->assertInstanceOf(stdClass::class, $result[0]);
        $this->assertSame('taylor', $result[1]);
    }

    public function testCallWithVariadicDependency(): void
    {
        $stub1 = new ContainerCallConcreteStub;
        $stub2 = new ContainerCallConcreteStub;

        $container = new Container;
        $container->bind(ContainerCallConcreteStub::class, function () use ($stub1, $stub2): array {
            return [
                $stub1,
                $stub2,
            ];
        });

        $result = $container->call(function (stdClass $foo, ContainerCallConcreteStub ...$bar): array {
            return func_get_args();
        });

        $this->assertInstanceOf(stdClass::class, $result[0]);
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[1]);
        $this->assertSame($stub1, $result[1]);
        $this->assertSame($stub2, $result[2]);
    }

    public function testCallWithCallableObject(): void
    {
        $container = new Container;
        $callable = new ContainerCallCallableStub;
        $result = $container->call($callable);
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('jeffrey', $result[1]);
    }

    public function testCallWithCallableClassString(): void
    {
        $container = new Container;
        $result = $container->call(ContainerCallCallableClassStringStub::class);
        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result[0]);
        $this->assertSame('jeffrey', $result[1]);
        $this->assertInstanceOf(ContainerTestCallStub::class, $result[2]);
    }

    public function testCallWithoutRequiredParamsThrowsException(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Unable to resolve dependency [Parameter #0 [ <required> $foo ]] in class Illuminate\Tests\Container\ContainerTestCallStub'));

        $container = new Container;
        $container->call(ContainerTestCallStub::class.'@unresolvable');
    }

    public function testCallWithUnnamedParametersThrowsException(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Unable to resolve dependency [Parameter #0 [ <required> $foo ]] in class Illuminate\Tests\Container\ContainerTestCallStub'));

        $container = new Container;
        $container->call([new ContainerTestCallStub, 'unresolvable'], ['foo', 'bar']);
    }

    public function testCallWithoutRequiredParamsOnClosureThrowsException(): void
    {
        $this->expectExceptionObject(new BindingResolutionException('Unable to resolve dependency [Parameter #0 [ <required> $foo ]] in class Illuminate\Tests\Container\ContainerCallTest'));

        $container = new Container;
        $container->call(function ($foo, $bar = 'default') {
            return $foo;
        });
    }

    public function testCallCleansUpBuildStackAfterException(): void
    {
        $container = new Container;

        $container->when(ContainerCallFailingStub::class)
            ->needs(ContainerCallConcreteStub::class)
            ->give(ContainerCallContextualConcreteStub::class);

        try {
            $container->call([new ContainerCallFailingStub, 'handle']);

            $this->fail('Expected the callback to throw an exception.');
        } catch (RuntimeException) {
            // Expected.
        }

        $dependency = $container->make(ContainerCallConcreteStub::class);

        $this->assertInstanceOf(ContainerCallConcreteStub::class, $dependency);
        $this->assertNotInstanceOf(ContainerCallContextualConcreteStub::class, $dependency);
    }

    public function testCallWithNullableClassParameterDefaultValue(): void
    {
        $container = new Container;

        $result = $container->call(function (?ContainerCallConcreteStub $stub = null): ?ContainerCallConcreteStub {
            return $stub;
        });

        $this->assertNull($result);
    }

    public function testCallWithNullableClassParameterDefaultValueWithBinding(): void
    {
        $container = new Container;
        $container->bind(ContainerCallConcreteStub::class);

        $result = $container->call(function (?ContainerCallConcreteStub $stub = null): ?ContainerCallConcreteStub {
            return $stub;
        });

        $this->assertInstanceOf(ContainerCallConcreteStub::class, $result);
    }
}

class ContainerTestCallStub
{
    public function work(): array
    {
        return func_get_args();
    }

    public function inject(ContainerCallConcreteStub $stub, $default = 'taylor'): array
    {
        return func_get_args();
    }

    public function unresolvable($foo, $bar): array
    {
        return func_get_args();
    }
}

class ContainerCallConcreteStub
{
    //
}

class ContainerCallContextualConcreteStub extends ContainerCallConcreteStub
{
    //
}

class ContainerCallFailingStub
{
    public function handle(ContainerCallConcreteStub $stub): never
    {
        throw new RuntimeException('Expected.');
    }
}

function containerTestInject(ContainerCallConcreteStub $stub, $default = 'taylor'): array
{
    return func_get_args();
}

class ContainerStaticMethodStub
{
    public static function inject(ContainerCallConcreteStub $stub, $default = 'taylor'): array
    {
        return func_get_args();
    }
}

class ContainerCallCallableStub
{
    public function __invoke(ContainerCallConcreteStub $stub, $default = 'jeffrey'): array
    {
        return func_get_args();
    }
}

class ContainerCallCallableClassStringStub
{
    /**
     * @var ContainerCallConcreteStub
     */
    public $stub;

    public function __construct(ContainerCallConcreteStub $stub, public $default = 'jeffrey')
    {
        $this->stub = $stub;
    }

    public function __invoke(ContainerTestCallStub $dependency): array
    {
        return [$this->stub, $this->default, $dependency];
    }
}
