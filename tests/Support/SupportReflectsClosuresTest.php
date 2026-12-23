<?php

namespace Illuminate\Tests\Support;

use Closure;
use Illuminate\Support\Traits\ReflectsClosures;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SupportReflectsClosuresTest extends TestCase
{
    public function testReflectsClosures(): void
    {
        $this->assertParameterTypes([ExampleParameter::class], function (ExampleParameter $one): never {
            // assert the Closure isn't actually executed
            throw new RuntimeException;
        });

        $this->assertParameterTypes([], function (): void {
            //
        });

        $this->assertParameterTypes([null], function ($one): void {
            //
        });

        $this->assertParameterTypes([null, ExampleParameter::class], function ($one, ?ExampleParameter $two = null): void {
            //
        });

        $this->assertParameterTypes([null, ExampleParameter::class], function (string $one, ?ExampleParameter $two): void {
            //
        });

        // Because the parameter is variadic, the closure will always receive an array.
        $this->assertParameterTypes([null], function (ExampleParameter ...$vars): void {
            //
        });
    }

    public function testItReturnsTheFirstParameterType(): void
    {
        $type = ReflectsClosuresClass::reflectFirst(function (ExampleParameter $a): void {
            //
        });

        $this->assertInstanceOf($type, new ExampleParameter);
    }

    public function testItThrowsWhenNoParameters(): void
    {
        $this->expectException(RuntimeException::class);

        ReflectsClosuresClass::reflectFirst(function (): void {
            //
        });
    }

    public function testItThrowsWhenNoFirstParameterType(): void
    {
        $this->expectException(RuntimeException::class);

        ReflectsClosuresClass::reflectFirst(function ($a, ExampleParameter $b): void {
            //
        });
    }

    public function testItWorksWithUnionTypes(): void
    {
        $types = ReflectsClosuresClass::reflectFirstAll(function (ExampleParameter $a, $b): void {
            //
        });

        $this->assertEquals([
            ExampleParameter::class,
        ], $types);

        $closure = require __DIR__.'/Fixtures/UnionTypesClosure.php';

        $types = ReflectsClosuresClass::reflectFirstAll($closure);

        $this->assertEquals([
            ExampleParameter::class,
            AnotherExampleParameter::class,
        ], $types);
    }

    public function testItWorksWithUnionTypesWithNoTypeHints(): void
    {
        $this->expectException(RuntimeException::class);

        ReflectsClosuresClass::reflectFirstAll(function ($a, $b): void {
            //
        });
    }

    public function testItWorksWithUnionTypesWithNoArguments(): void
    {
        $this->expectException(RuntimeException::class);

        ReflectsClosuresClass::reflectFirstAll(function (): void {
            //
        });
    }

    public function testItThrowsWhenFirstParameterHasNoTypeHintEvenIfLaterParameterDoes(): void
    {
        $this->expectExceptionObject(new RuntimeException('The first parameter of the given Closure is missing a type hint.'));

        ReflectsClosuresClass::reflectFirstAll(function ($a, ExampleParameter $b): void {
            //
        });
    }

    public function testClosureReturnTypesReturnsClassReturnType(): void
    {
        $this->assertSame(
            [ExampleParameter::class],
            ReflectsClosuresClass::reflectReturnTypes(fn (): ExampleParameter => new ExampleParameter)
        );
    }

    public function testClosureReturnTypesExcludesBuiltinReturnType(): void
    {
        $this->assertSame(
            [],
            ReflectsClosuresClass::reflectReturnTypes(fn (): string => 'foo')
        );
    }

    public function testClosureReturnTypesReturnsEmptyArrayWhenNoReturnType(): void
    {
        $this->assertSame(
            [],
            ReflectsClosuresClass::reflectReturnTypes(fn (): string => 'foo')
        );
    }

    public function testClosureReturnTypesExcludesSelfAndStaticReturnTypes(): void
    {
        $this->assertSame([], ReflectsClosuresClass::reflectReturnTypes(ReflectsClosuresClass::closureWithSelfReturnType()));
        $this->assertSame([], ReflectsClosuresClass::reflectReturnTypes(ReflectsClosuresClass::closureWithStaticReturnType()));
    }

    public function testClosureReturnTypesKeepsOnlyClassTypesFromUnionReturnType(): void
    {
        $this->assertSame(
            [ExampleParameter::class],
            ReflectsClosuresClass::reflectReturnTypes(fn (): ExampleParameter|string => new ExampleParameter)
        );

        $this->assertSame(
            [ExampleParameter::class, AnotherExampleParameter::class],
            ReflectsClosuresClass::reflectReturnTypes(fn (): ExampleParameter|AnotherExampleParameter => new ExampleParameter)
        );
    }

    public function testClosureReturnTypesReturnsEmptyArrayForIntersectionReturnType(): void
    {
        $this->assertSame(
            [],
            ReflectsClosuresClass::reflectReturnTypes(fn (): ReflectsClosuresInterfaceOne&ReflectsClosuresInterfaceTwo => new ReflectsClosuresBothInterfaces)
        );
    }

    /**
     * @param  array<string|null>  $expected
     */
    private function assertParameterTypes(array $expected, $closure): void
    {
        $types = ReflectsClosuresClass::reflect($closure);

        $this->assertSame($expected, $types);
    }
}

class ReflectsClosuresClass
{
    use ReflectsClosures;

    public static function reflect($closure): array
    {
        return array_values((new static)->closureParameterTypes($closure));
    }

    public static function reflectFirst($closure)
    {
        return (new static)->firstClosureParameterType($closure);
    }

    public static function reflectFirstAll($closure)
    {
        return (new static)->firstClosureParameterTypes($closure);
    }

    public static function reflectReturnTypes($closure)
    {
        return (new static)->closureReturnTypes($closure);
    }

    public static function closureWithSelfReturnType(): Closure
    {
        return function (): self {
            return new self;
        };
    }

    public static function closureWithStaticReturnType(): Closure
    {
        return function (): static {
            return new static;
        };
    }
}

class ExampleParameter
{
    //
}

class AnotherExampleParameter
{
    //
}

interface ReflectsClosuresInterfaceOne
{
    //
}

interface ReflectsClosuresInterfaceTwo
{
    //
}

class ReflectsClosuresBothInterfaces implements ReflectsClosuresInterfaceOne, ReflectsClosuresInterfaceTwo
{
    //
}
