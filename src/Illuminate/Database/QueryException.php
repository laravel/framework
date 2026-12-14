<?php

namespace Illuminate\Database;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDOException;
use Throwable;

use function is_array;

class QueryException extends PDOException
{
    /**
     * The bindings for the query.
     *
     * @var array
     */
    protected $bindings;

    /**
     * The connection details for the query (host, port, database, etc.).
     *
     * @var array
     */
    protected $connectionDetails = [];

    /**
     * Create a new query exception instance.
     *
     * @param  string  $connectionName  The database connection name.
     * @param  string  $sql  The SQL for the query.
     * @param  null|'read'|'write'|'direct'  $readWriteType  The PDO read / write type for the executed query.
     * @param  bool  $maskBindings
     */
    public function __construct(
        public $connectionName,
        protected $sql,
        array $bindings,
        Throwable $previous,
        array $connectionDetails = [],
        public $readWriteType = null,
        $maskBindings = false,
    ) {
        parent::__construct('', 0, $previous);

        $this->bindings = $bindings;
        $this->connectionDetails = $connectionDetails;
        $this->code = $previous->getCode();
        $this->message = $this->formatMessage($connectionName, $sql, $bindings, $previous, $maskBindings);

        if ($previous instanceof PDOException) {
            $this->errorInfo = $previous->errorInfo;
        }
    }

    /**
     * Format the SQL error message.
     *
     * @param  string  $connectionName
     * @param  string  $sql
     * @param  array  $bindings
     * @param  bool  $maskBindings
     * @return string
     */
    protected function formatMessage($connectionName, $sql, $bindings, Throwable $previous, $maskBindings = false)
    {
        $details = $this->formatConnectionDetails();

        $sql = $maskBindings ? $sql : Str::replaceArray('?', $bindings, $sql);

        return $previous->getMessage().' (Connection: '.$connectionName.$details.', SQL: '.$sql.')';
    }

    /**
     * Format the connection details for the error message.
     *
     * @return string
     */
    protected function formatConnectionDetails()
    {
        if (empty($this->connectionDetails)) {
            return '';
        }

        $driver = $this->connectionDetails['driver'] ?? '';

        $segments = [];

        if ($driver !== 'sqlite') {
            if (! empty($this->connectionDetails['unix_socket'])) {
                $segments[] = 'Socket: '.$this->connectionDetails['unix_socket'];
            } else {
                $host = $this->connectionDetails['host'] ?? '';

                $segments[] = 'Host: '.(is_array($host) ? implode(', ', $host) : $host);
                $segments[] = 'Port: '.($this->connectionDetails['port'] ?? '');
            }
        }

        $segments[] = 'Database: '.($this->connectionDetails['database'] ?? '');

        return ', '.implode(', ', $segments);
    }

    /**
     * Get the connection name for the query.
     *
     * @return string
     */
    public function getConnectionName()
    {
        return $this->connectionName;
    }

    /**
     * Get the SQL for the query.
     *
     * @return string
     */
    public function getSql()
    {
        return $this->sql;
    }

    /**
     * Get the raw SQL representation of the query with embedded bindings.
     */
    public function getRawSql(): string
    {
        return DB::connection($this->getConnectionName())
            ->getQueryGrammar()
            ->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings());
    }

    /**
     * Get the bindings for the query.
     *
     * @return array
     */
    public function getBindings()
    {
        return $this->bindings;
    }

    /**
     * Get information about the connection such as host, port, database, etc.
     *
     * @return array
     */
    public function getConnectionDetails()
    {
        return $this->connectionDetails;
    }
}
