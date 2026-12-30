<?php

use Illuminate\Support\Stringable;

use function PHPStan\Testing\assertType;

$stringable = new Stringable();

assertType('Illuminate\Support\Collection<int, string>', $stringable->explode(''));

assertType('Illuminate\Support\Collection<int, string>', $stringable->split(1));

assertType('Illuminate\Support\Collection<int, string>', $stringable->ucsplit());

assertType("'n/a'|Illuminate\Support\Stringable", $stringable->whenEmpty(fn () => 'n/a'));

assertType('Illuminate\Support\Stringable', $stringable->whenContains('a', fn (Stringable $string) => $string->append('b')));

$callback = function (Stringable $string): void {
};

assertType('Illuminate\Support\Stringable', $stringable->whenContains('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenContainsAll(['a', 'b'], $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenEmpty($callback));
assertType('Illuminate\Support\Stringable', $stringable->whenNotEmpty($callback));
assertType('Illuminate\Support\Stringable', $stringable->whenEndsWith('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenDoesntEndWith('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenExactly('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenNotExactly('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenIs('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenIsAscii($callback));
assertType('Illuminate\Support\Stringable', $stringable->whenIsUuid($callback));
assertType('Illuminate\Support\Stringable', $stringable->whenIsUlid($callback));
assertType('Illuminate\Support\Stringable', $stringable->whenStartsWith('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenDoesntStartWith('a', $callback));
assertType('Illuminate\Support\Stringable', $stringable->whenTest('/a/', $callback));

assertType('1|Illuminate\Support\Stringable', $stringable->whenContains('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenContainsAll(['a', 'b'], $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenEmpty($callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenNotEmpty($callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenEndsWith('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenDoesntEndWith('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenExactly('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenNotExactly('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenIs('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenIsAscii($callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenIsUuid($callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenIsUlid($callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenStartsWith('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenDoesntStartWith('a', $callback, fn (): int => 1));
assertType('1|Illuminate\Support\Stringable', $stringable->whenTest('/a/', $callback, fn (): int => 1));
