<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\Once;
use PHPUnit\Framework\TestCase;
use stdClass;

use function count;

class OnceTest extends TestCase
{
    protected function tearDown(): void
    {
        Once::enable();
    }

    public function testResultMemoization(): void
    {
        $instance = new class
        {
            public function rand()
            {
                return once(fn (): int => mt_rand(1, PHP_INT_MAX));
            }
        };

        $first = $instance->rand();
        $second = $instance->rand();

        $this->assertSame($first, $second);
    }

    public function testCallableIsCalledOnce(): void
    {
        $instance = new class
        {
            public int $count = 0;

            public function increment()
            {
                return once(fn () => ++$this->count);
            }
        };

        $first = $instance->increment();
        $second = $instance->increment();

        $this->assertSame(1, $first);
        $this->assertSame(1, $second);
        $this->assertSame(1, $instance->count);
    }

    public function testFlush(): void
    {
        $instance = new MyClass();

        $first = $instance->rand();

        Once::flush();

        $second = $instance->rand();

        $this->assertNotSame($first, $second);

        Once::disable();
        Once::flush();

        $first = $instance->rand();
        $second = $instance->rand();

        $this->assertNotSame($first, $second);
    }

    public function testNotMemoizedWhenObjectIsGarbageCollected(): void
    {
        $instance = new MyClass();

        $first = $instance->rand();
        unset($instance);
        gc_collect_cycles();
        $instance = new MyClass();
        $second = $instance->rand();

        $this->assertNotSame($first, $second);
    }

    public function testIsNotMemoizedWhenCallableUsesChanges(): void
    {
        $instance = new class()
        {
            public function rand(string $letter)
            {
                return once(function () use ($letter): string {
                    return $letter.mt_rand(1, 10000000);
                });
            }
        };

        $first = $instance->rand('a');
        $second = $instance->rand('b');

        $this->assertNotSame($first, $second);

        $first = $instance->rand('a');
        $second = $instance->rand('a');

        $this->assertSame($first, $second);

        $results = [];
        $letter = 'a';

        a:
        $results[] = once(fn (): string => $letter.mt_rand(1, 10000000));

        if (count($results) < 2) {
            goto a;
        }

        $this->assertSame($results[0], $results[1]);
    }

    public function testIsNotMemoizedWhenObjectIdIsReused(): void
    {
        $instance = new class()
        {
            public function name(object $user)
            {
                return once(fn () => $user->name);
            }
        };

        $names = array_map(fn ($i): string => "user {$i}", range(1, 10));

        $results = [];

        foreach ($names as $name) {
            $user = new stdClass;
            $user->name = $name;

            $results[] = $instance->name($user);
        }

        $this->assertSame($names, $results);
    }

    public function testUsageOfThis(): void
    {
        $instance = new MyClass();

        $first = $instance->callRand();
        $second = $instance->callRand();

        $this->assertSame($first, $second);
    }

    public function testInvokables(): void
    {
        $invokable = new class
        {
            public static $count = 0;

            public function __invoke()
            {
                return static::$count = static::$count + 1;
            }
        };

        $instance = new class($invokable)
        {
            public function __construct(protected $invokable)
            {
            }

            public function call()
            {
                return once($this->invokable);
            }
        };

        $first = $instance->call();
        $second = $instance->call();
        $third = $instance->call();

        $this->assertSame($first, $second);
        $this->assertSame($first, $third);
        $this->assertSame(1, $invokable::$count);
    }

    public function testFirstClassCallableSyntax(): void
    {
        $instance = new class
        {
            public function rand()
            {
                return once(MyClass::staticRand(...));
            }
        };

        $first = $instance->rand();
        $second = $instance->rand();

        $this->assertSame($first, $second);
    }

    public function testFirstClassCallableSyntaxWithArraySyntax(): void
    {
        $instance = new class
        {
            public function rand()
            {
                return once(MyClass::staticRand(...));
            }
        };

        $first = $instance->rand();
        $second = $instance->rand();

        $this->assertSame($first, $second);
    }

    public function testStaticMemoization(): void
    {
        $first = MyClass::staticRand();
        $second = MyClass::staticRand();

        $this->assertSame($first, $second);
    }

    public function testMemoizationWhenOnceIsWithinClosure(): void
    {
        $resolver = fn () => once(fn (): int => mt_rand(1, PHP_INT_MAX));

        $first = $resolver();
        $second = $resolver();

        $this->assertSame($first, $second);
    }

    public function testMemoizationOnGlobalFunctions(): void
    {
        $first = my_rand();
        $second = my_rand();

        $this->assertSame($first, $second);
    }

    public function testDisable(): void
    {
        Once::disable();

        $first = my_rand();
        $second = my_rand();

        $this->assertNotSame($first, $second);
    }

    public function testTemporaryDisable(): void
    {
        $first = my_rand();
        $second = my_rand();

        Once::disable();

        $third = my_rand();

        Once::enable();

        $fourth = my_rand();

        $this->assertSame($first, $second);
        $this->assertNotSame($first, $third);
        $this->assertSame($first, $fourth);
    }

    public function testMemoizationWithinEvals(): void
    {
        $firstResolver = eval('return fn () => once( function () { return random_int(1, PHP_INT_MAX); } ) ;');

        $firstA = $firstResolver();
        $firstB = $firstResolver();

        $secondResolver = eval('return fn () => fn () => once( function () { return random_int(1, PHP_INT_MAX); } ) ;');

        $secondA = $secondResolver()();
        $secondB = $secondResolver()();

        $third = eval('return once( function () { return random_int(1, PHP_INT_MAX); } ) ;');
        $fourth = eval('return once( function () { return random_int(1, PHP_INT_MAX); } ) ;');

        $this->assertNotSame($firstA, $firstB);
        $this->assertNotSame($secondA, $secondB);
        $this->assertNotSame($third, $fourth);
    }

    public function testMemoizationOnSameLine(): void
    {
        $this->markTestSkipped('This test shows a limitation of the current implementation.');

        $result = [once(fn (): int => mt_rand(1, PHP_INT_MAX)), once(fn (): int => mt_rand(1, PHP_INT_MAX))];

        $this->assertNotSame($result[0], $result[1]);
    }

    public function testResultIsDifferentWhenCalledFromDifferentClosures(): void
    {
        $resolver = fn () => once(fn (): int => mt_rand(1, PHP_INT_MAX));
        $resolver2 = fn () => once(fn (): int => mt_rand(1, PHP_INT_MAX));

        $first = $resolver();
        $second = $resolver2();

        $this->assertNotSame($first, $second);
    }

    public function testResultIsMemoizedWhenCalledFromMethodsWithSameName(): void
    {
        $instanceA = new class
        {
            public function rand()
            {
                return once(fn (): int => mt_rand(1, PHP_INT_MAX));
            }
        };

        $instanceB = new class
        {
            public function rand()
            {
                return once(fn (): int => mt_rand(1, PHP_INT_MAX));
            }
        };

        $first = $instanceA->rand();
        $second = $instanceB->rand();

        $this->assertNotSame($first, $second);
    }

    public function testRecursiveOnceCalls(): void
    {
        $instance = new class
        {
            public function rand()
            {
                return once(fn () => once(fn (): int => mt_rand(1, PHP_INT_MAX)));
            }
        };

        $first = $instance->rand();
        $second = $instance->rand();

        $this->assertSame($first, $second);
    }

    public function testGlobalClosures(): void
    {
        $first = $GLOBALS['onceable1']();
        $second = $GLOBALS['onceable1']();

        $this->assertSame($first, $second);

        $third = $GLOBALS['onceable2']();
        $fourth = $GLOBALS['onceable2']();

        $this->assertSame($third, $fourth);

        $this->assertNotSame($first, $third);
    }

    public function testMemoizationNullValues(): void
    {
        $instance = new class
        {
            public $i = 0;

            public function null()
            {
                return once(function (): null {
                    $this->i++;

                    return null;
                });
            }
        };

        $this->assertSame($instance->null(), $instance->null());
        $this->assertSame(1, $instance->i);
    }

    public function testExtendedStaticClassOnceCalls(): void
    {
        $first = MyClass::staticRand();
        $second = MyExtendedClass::staticRand();

        $this->assertNotSame($first, $second);
    }
}

$letter = 'a';

$GLOBALS['onceable1'] = fn () => once(fn (): string => $letter.mt_rand(1, PHP_INT_MAX));
$GLOBALS['onceable2'] = fn () => once(fn (): string => $letter.mt_rand(1, PHP_INT_MAX));

function my_rand()
{
    return once(fn (): int => mt_rand(1, PHP_INT_MAX));
}

class MyClass
{
    public function rand()
    {
        return once(fn (): int => mt_rand(1, PHP_INT_MAX));
    }

    public static function staticRand()
    {
        return once(fn (): int => mt_rand(1, PHP_INT_MAX));
    }

    public function callRand()
    {
        return once(fn () => $this->rand());
    }
}

class MyExtendedClass extends MyClass
{
}
