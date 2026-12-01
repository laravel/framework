<?php

use Illuminate\Redis\Connections\PhpRedisConnection;

use function PHPStan\Testing\assertType;

/** @var PhpRedisConnection $connection */
$connection = resolve(PhpRedisConnection::class);

assertType("'foo'", $connection->withoutSerializationOrCompression(fn () => 'foo'));
assertType('array|Redis|false', $connection->transaction(function (Redis $transaction) {
    $transaction->set('foo', 'bar');
}));
