<?php

namespace Illuminate\Validation;

use Closure;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Collection;

class DatabasePresenceVerifier implements DatabasePresenceVerifierInterface
{
    /**
     * The database connection instance.
     *
     * @var \Illuminate\Database\ConnectionResolverInterface
     */
    protected $db;

    /**
     * The database connection to use.
     *
     * @var string|null
     */
    protected $connection;

    /**
     * Create a new database presence verifier.
     *
     * @param  \Illuminate\Database\ConnectionResolverInterface  $db
     */
    public function __construct(ConnectionResolverInterface $db)
    {
        $this->db = $db;
    }

    /**
     * Count the number of objects in a collection having the given value.
     *
     * @param  string  $collection
     * @param  string  $column
     * @param  string  $value
     * @param  int|string|null  $excludeId
     * @param  string|null  $idColumn
     * @param  array  $extra
     * @return int
     */
    public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = [])
    {
        return $this->presenceQuery($collection, $column, $value, $excludeId, $idColumn, $extra)->count();
    }

    /**
     * Determine which of the given values exist in a collection.
     *
     * The database compares every value on its own, exactly like "getCount" does, so
     * its collation and type conversion rules still decide what counts as a match.
     *
     * @param  string  $collection
     * @param  string  $column
     * @param  array<int, int|string>  $values
     * @param  int|string|null  $excludeId
     * @param  string|null  $idColumn
     * @param  array  $extra
     * @return array<int, int>
     */
    public function getExistence($collection, $column, array $values, $excludeId = null, $idColumn = null, array $extra = [])
    {
        $query = $this->presenceQuery($collection, $column, $values[0], $excludeId, $idColumn, $extra)->selectRaw('1');

        $sql = 'case when exists('.$query->toSql().') then 1 else 0 end as value_';

        $bindings = array_slice($query->getBindings(), 1);

        // SQL Server accepts at most 2,100 bindings in one query...
        $size = max(1, min(200, intdiv(2000, count($bindings) + 1)));

        return (new Collection($values))->chunk($size)->flatMap(function ($chunk) use ($query, $sql, $bindings) {
            $chunk = $chunk->values();

            return array_map(intval(...), array_values((array) $query->getConnection()->selectOne(
                'select '.$chunk->keys()->map(fn ($key) => $sql.$key)->implode(', '),
                $chunk->flatMap(fn ($value) => [$value, ...$bindings])->all(),
                false
            )));
        })->all();
    }

    /**
     * Get the query for the objects in a collection having the given value.
     *
     * @param  string  $collection
     * @param  string  $column
     * @param  string  $value
     * @param  int|string|null  $excludeId
     * @param  string|null  $idColumn
     * @param  array  $extra
     * @return \Illuminate\Database\Query\Builder
     */
    protected function presenceQuery($collection, $column, $value, $excludeId, $idColumn, array $extra)
    {
        $query = $this->table($collection)->where($column, '=', $value);

        if (! is_null($excludeId) && $excludeId !== 'NULL') {
            $query->where($idColumn ?: 'id', '<>', $excludeId);
        }

        return $this->addConditions($query, $extra);
    }

    /**
     * Count the number of objects in a collection with the given values.
     *
     * @param  string  $collection
     * @param  string  $column
     * @param  array  $values
     * @param  array  $extra
     * @return int
     */
    public function getMultiCount($collection, $column, array $values, array $extra = [])
    {
        $query = $this->table($collection)->whereIn($column, $values);

        return $this->addConditions($query, $extra)->distinct()->count($column);
    }

    /**
     * Add the given conditions to the query.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  array  $conditions
     * @return \Illuminate\Database\Query\Builder
     */
    protected function addConditions($query, $conditions)
    {
        foreach ($conditions as $key => $value) {
            if ($value instanceof Closure) {
                $query->where(function ($query) use ($value) {
                    $value($query);
                });
            } else {
                $this->addWhere($query, $key, $value);
            }
        }

        return $query;
    }

    /**
     * Add a "where" clause to the given query.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  string  $key
     * @param  string  $extraValue
     * @return void
     */
    protected function addWhere($query, $key, $extraValue)
    {
        if ($extraValue === 'NULL') {
            $query->whereNull($key);
        } elseif ($extraValue === 'NOT_NULL') {
            $query->whereNotNull($key);
        } elseif (str_starts_with($extraValue, '!')) {
            $query->where($key, '!=', mb_substr($extraValue, 1));
        } else {
            $query->where($key, $extraValue);
        }
    }

    /**
     * Get a query builder for the given table.
     *
     * @param  string  $table
     * @return \Illuminate\Database\Query\Builder
     */
    protected function table($table)
    {
        return $this->db->connection($this->connection)->table($table)->useWritePdo();
    }

    /**
     * Set the connection to be used.
     *
     * @param  string|null  $connection
     * @return void
     */
    public function setConnection($connection)
    {
        $this->connection = $connection;
    }
}
