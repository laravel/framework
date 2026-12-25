<?php

namespace Illuminate\Foundation\Testing;

use PDO;
use PDOException;

use function is_null;

trait WithCachedConnections
{
    /**
     * Use the database connections kept open by the previous test, and keep this test's open for the next.
     */
    protected function restoreCachedConnections(): void
    {
        if (! method_exists($this, 'connectionsToTransact')) {
            return;
        }

        $connections = [];

        foreach ($this->connectionsToTransact() as $name) {
            $connections[] = $connection = $this->app->make('db')->connection($name);

            [$config, $pdo] = CachedState::$cachedConnections[$connection->getName()] ?? [null, null];

            // Only the connection should hold the PDO during the test, so that disconnecting still closes it...
            unset(CachedState::$cachedConnections[$connection->getName()]);

            if (! is_null($pdo) && $config === $connection->getConfig()) {
                $connection->setPdo($pdo);
            }

            unset($pdo);
        }

        // This runs before the transactions are rolled back, as the connections are disconnected right after...
        $this->beforeApplicationDestroyed(function () use ($connections): void {
            foreach ($connections as $connection) {
                if (($pdo = $connection->getRawPdo()) instanceof PDO) {
                    CachedState::$cachedConnections[$connection->getName()] = [$connection->getConfig(), $pdo];
                }
            }
        });
    }

    /**
     * Roll back any transaction the test left open, as closing the connections would have.
     */
    protected function tearDownWithCachedConnections(): void
    {
        foreach (CachedState::$cachedConnections as $name => [, $pdo]) {
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } catch (PDOException) {
                unset(CachedState::$cachedConnections[$name]);
            }
        }
    }
}
