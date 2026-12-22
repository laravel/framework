<?php

use function PHPStan\Testing\assertType;

assertType("'foo'", value('foo', 42));
assertType('42', value(fn (): int => 42));
assertType('42', value(function ($foo): int {
    assertType('true', $foo);

    return 42;
}, true));

assertType("'foo'", when(true, 'foo'));
assertType("'foo'", when(true, 'foo', 42));
assertType('null', when(false, 'foo'));
assertType('42', when(false, 'foo', 42));
assertType("'foo'", when(true, fn (): string => 'foo'));
assertType("'foo'", when(true, fn (): string => 'foo', fn (): int => 42));
assertType('null', when(false, fn (): string => 'foo'));
assertType('42', when(false, fn (): string => 'foo', fn (): int => 42));
assertType("'foo'", when(1, 'foo', 42));
assertType("'foo'", when(42, 'foo'));
assertType('null', when(0, 'foo'));
assertType('null', when(-42, 'foo'));
assertType('null', when(null, 'foo'));
assertType('42', when(['foo'], 42));
assertType('null', when([], 42));
assertType('42|null', when(random_int(0, 1), 42));
assertType('42|1337', when(random_int(0, 1), 42, 1337));
assertType("array{'bar'}|array{'foo'}", when(random_int(0, 1), ['foo'], ['bar']));
assertType('42|null', when(fn (): int => random_int(0, 1), 42));
assertType('42|1337', when(fn (): int => random_int(0, 1), 42, 1337));
