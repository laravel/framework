<?php

namespace Illuminate\Database\Events;

class SchemaLoaded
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
     * @param  \Illuminate\Database\Connection  $connection  The database connection instance.
     * @param  string  $path  The path to the schema dump.
     */
    public function __construct(
        public $connection,
        public $path,
    ) {
        $this->connectionName = $connection->getName();
    }
}
