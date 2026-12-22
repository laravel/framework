<?php

use Illuminate\Database\Connection;

use function PHPStan\Testing\assertType;

/** @var Connection $connection */
$connection = resolve(Connection::class);

assertType("'foo'", $connection->withoutPretending(fn (): string => 'foo'));
assertType("'foo'", $connection->withoutTablePrefix(fn (): string => 'foo'));
