<?php

use Illuminate\Redis\Connections\PhpRedisConnection;

use function PHPStan\Testing\assertType;

/** @var PhpRedisConnection $connection */
$connection = resolve(PhpRedisConnection::class);

assertType("'foo'", $connection->withoutSerializationOrCompression(fn (): string => 'foo'));
assertType('array|false', $connection->transaction(function (Redis $transaction): void {
    $transaction->set('foo', 'bar');
}));
assertType('Redis', $connection->transaction());

assertType('array', $connection->pipeline(function (Redis $pipeline): void {
    $pipeline->set('foo', 'bar');
}));
assertType('Redis', $connection->pipeline());
