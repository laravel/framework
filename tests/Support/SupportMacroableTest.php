<?php

namespace Illuminate\Tests\Support;

use BadMethodCallException;
use Illuminate\Support\Traits\Macroable;
use PHPUnit\Framework\TestCase;

final class SupportMacroableTest extends TestCase
{
    private ?EmptyMacroable $macroable = null;

    protected function setUp(): void
    {
        $this->macroable = $this->createObjectForTrait();
    }

    private function createObjectForTrait(): EmptyMacroable
    {
        return new EmptyMacroable;
    }

    public function testRegisterMacro(): void
    {
        $macroable = $this->macroable;
        $macroable::macro(self::class, function (): string {
            return 'Taylor';
        });
        $this->assertSame('Taylor', $macroable::{self::class}());
    }

    public function testHasMacro(): void
    {
        $macroable = $this->macroable;
        $macroable::macro('foo', function (): string {
            return 'Taylor';
        });
        $this->assertTrue($macroable::hasMacro('foo'));
        $this->assertFalse($macroable::hasMacro('bar'));
    }

    public function testRegisterMacroAndCallWithoutStatic(): void
    {
        $macroable = $this->macroable;
        $macroable::macro(self::class, function (): string {
            return 'Taylor';
        });
        $this->assertSame('Taylor', $macroable->{self::class}());
    }

    public function testWhenCallingMacroClosureIsBoundToObject(): void
    {
        TestMacroable::macro('tryInstance', function () {
            return $this->protectedVariable;
        });
        TestMacroable::macro('tryStatic', function () {
            return static::getProtectedStatic();
        });
        $instance = new TestMacroable;

        $result = $instance->tryInstance();
        $this->assertSame('instance', $result);

        $result = TestMacroable::tryStatic();
        $this->assertSame('static', $result);
    }

    public function testClassBasedMacros(): void
    {
        TestMacroable::mixin(new TestMixin);
        $instance = new TestMacroable;
        $this->assertSame('instance-Adam', $instance->methodOne('Adam'));
    }

    public function testClassBasedMacrosNoReplace(): void
    {
        TestMacroable::macro('methodThree', function (): string {
            return 'bar';
        });
        TestMacroable::mixin(new TestMixin, false);
        $instance = new TestMacroable;
        $this->assertSame('bar', $instance->methodThree());

        TestMacroable::mixin(new TestMixin);
        $this->assertSame('foo', $instance->methodThree());
    }

    public function testFlushMacros(): void
    {
        TestMacroable::macro('flushMethod', function (): string {
            return 'flushMethod';
        });

        $instance = new TestMacroable;

        $this->assertSame('flushMethod', $instance->flushMethod());

        TestMacroable::flushMacros();

        $this->expectException(BadMethodCallException::class);

        $instance->flushMethod();
    }

    public function testFlushMacrosStatic(): void
    {
        TestMacroable::macro('flushMethod', function (): string {
            return 'flushMethod';
        });

        $instance = new TestMacroable;

        $this->assertSame('flushMethod', $instance::flushMethod());

        TestMacroable::flushMacros();

        $this->expectException(BadMethodCallException::class);

        $instance::flushMethod();
    }

    public function testMacroWithArguments(): void
    {
        $this->macroable::macro('concatenate', function ($arg1, $arg2): string {
            return $arg1.' '.$arg2;
        });

        $result = $this->macroable::concatenate('Hello', 'World');
        $this->assertSame('Hello World', $result);
    }

    public function testMacroWithDefaultArguments(): void
    {
        $this->macroable::macro('greet', function ($name = 'Guest'): string {
            return 'Hello, '.$name;
        });

        $this->assertSame('Hello, Guest', $this->macroable::greet());
        $this->assertSame('Hello, Saleh', $this->macroable::greet('Saleh'));
    }

    public function testCallingUndefinedMacroThrowsException(): void
    {
        $this->expectException(BadMethodCallException::class);

        $this->macroable::nonExistentMacro();
    }

    public function testMethodConflictDoesNotThrowException(): void
    {
        $this->macroable::macro('existingMethod', function (): string {
            return 'oldMethod';
        });

        // Replacing existing macro.
        $this->macroable::macro('existingMethod', function (): string {
            return 'newMethod';
        });

        $this->assertSame('newMethod', $this->macroable::existingMethod());
    }

    public function testStaticCallOfNonStaticClosure(): void
    {
        $this->macroable::macro('nonStaticClosure', function (): string {
            return 'Taylor';
        });

        $this->assertSame('Taylor', $this->macroable::nonStaticClosure());
    }

    public function testNonStaticCallOfNonStaticClosure(): void
    {
        $this->macroable::macro('nonStaticClosure', function (): string {
            return 'Taylor';
        });

        $this->assertSame('Taylor', $this->macroable->nonStaticClosure());
    }

    public function testStaticCallOfStaticClosure(): void
    {
        $this->macroable::macro('staticClosure', static function (): string {
            return 'Taylor';
        });

        $this->assertSame('Taylor', $this->macroable::staticClosure());
    }

    public function testNonStaticCallOfStaticClosure(): void
    {
        $this->macroable::macro('staticClosure', static function (): string {
            return 'Taylor';
        });

        $this->assertSame('Taylor', $this->macroable->staticClosure());
    }
}

class EmptyMacroable
{
    use Macroable;
}

class TestMacroable
{
    use Macroable;

    protected $protectedVariable = 'instance';

    protected static function getProtectedStatic(): string
    {
        return 'static';
    }
}

class TestMixin
{
    public function methodOne()
    {
        return function ($value) {
            return $this->methodTwo($value);
        };
    }

    protected function methodTwo()
    {
        return function ($value): string {
            return $this->protectedVariable.'-'.$value;
        };
    }

    protected function methodThree()
    {
        return function (): string {
            return 'foo';
        };
    }
}
