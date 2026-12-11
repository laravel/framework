<?php

namespace Illuminate\Redis;

use ErrorException;
use Illuminate\Support\Str;
use RedisClusterException;
use RedisException;
use Throwable;

trait DetectsLostConnections
{
    /**
     * Determine if the given exception was caused by a lost connection to the Redis server.
     *
     * @return bool
     */
    protected function causedByLostConnection(Throwable $e)
    {
        if (! $e instanceof RedisClusterException && ! $e instanceof RedisException && ! $e instanceof ErrorException) {
            return false;
        }

        return Str::contains($e->getMessage(), [
            'went away',
            'socket',
            'Error while reading',
            'read error on connection',
            'READONLY',
            'Connection lost',
            'Connection closed',
            'Error processing response from Redis node',
            'Connection reset by peer',
            "Can't communicate with any node in the cluster",
            'Broken pipe',
        ]);
    }
}
