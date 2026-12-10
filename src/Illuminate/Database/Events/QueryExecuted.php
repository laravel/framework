<?php

namespace Illuminate\Database\Events;

class QueryExecuted
{
    /**
     * The database connection name.
     *
     * @var string
     */
    public $connectionName;

    /**
     * Create a new event instance.
     *
     * @param  string  $sql  The SQL query that was executed.
     * @param  array  $bindings  The array of query bindings.
     * @param  float|null  $time  The number of milliseconds it took to execute the query.
     * @param  \Illuminate\Database\Connection  $connection  The database connection instance.
     * @param  null|'read'|'write'|'direct'  $readWriteType  The PDO read / write type for the executed query.
     */
    public function __construct(
        public $sql,
        public $bindings,
        public $time,
        public $connection,
        public $readWriteType = null,
    ) {
        $this->connectionName = $connection->getName();
    }

    /**
     * Get the raw SQL representation of the query with embedded bindings.
     *
     * @return string
     */
    public function toRawSql()
    {
        return $this->connection
            ->query()
            ->getGrammar()
            ->substituteBindingsIntoRawSql($this->sql, $this->connection->prepareBindings($this->bindings));
    }
}
