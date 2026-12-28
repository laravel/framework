<?php

namespace Illuminate\Foundation\Testing;

use PDO;
use RuntimeException;

trait DatabaseTransactions
{
    /**
     * Handle database transactions on the specified connections.
     *
     * @return void
     */
    public function beginDatabaseTransaction()
    {
        $database = $this->app->make('db');

        $connections = $this->connectionsToTransact();

        $this->app->instance('db.transactions', $transactionsManager = new DatabaseTransactionsManager($connections));

        foreach ($connections as $name) {
            $connection = $database->connection($name);
            $connection->setTransactionManager($transactionsManager);
            $dispatcher = $connection->getEventDispatcher();

            $connection->unsetEventDispatcher();
            $connection->beginTransaction();
            $connection->setEventDispatcher($dispatcher);
        }

        $this->beforeApplicationDestroyed(function () use ($database) {
            $endedConnections = [];

            foreach ($this->connectionsToTransact() as $name) {
                $connection = $database->connection($name);

                if ($connection->transactionLevel() === 0 && $connection->getRawPdo() instanceof PDO) {
                    $endedConnections[] = $connection->getName();
                }

                $dispatcher = $connection->getEventDispatcher();

                $connection->unsetEventDispatcher();
                $connection->rollBack();
                $connection->setEventDispatcher($dispatcher);
                $connection->disconnect();
            }

            if (! empty($endedConnections)) {
                throw new RuntimeException(sprintf(
                    'The test transaction on the [%s] database connection was ended before the test finished, so anything the test wrote after that was not rolled back. This is usually caused by committing the transaction or by rolling back a transaction that was never started.',
                    implode(', ', $endedConnections),
                ));
            }
        });
    }

    /**
     * The database connections that should have transactions.
     *
     * @return array
     */
    protected function connectionsToTransact()
    {
        return property_exists($this, 'connectionsToTransact')
            ? $this->connectionsToTransact
            : [null];
    }
}
