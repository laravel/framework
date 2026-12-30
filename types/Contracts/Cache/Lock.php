<?php

use Illuminate\Contracts\Cache\Lock;

use function PHPStan\Testing\assertType;

/** @var Lock $lock */
$lock = resolve(Lock::class);

assertType('bool', $lock->get());
assertType('mixed', $lock->get(fn (): int => 1));

assertType('true', $lock->block(5));
assertType('mixed', $lock->block(5, fn (): int => 1));
