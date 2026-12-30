<?php

use Illuminate\Support\Benchmark;

use function PHPStan\Testing\assertType;

assertType('float', Benchmark::measure(fn (): int => 1));
assertType('array<float|int|null>', Benchmark::measure(['one' => fn (): int => 1, 'two' => fn (): int => 2]));
