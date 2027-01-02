<?php

namespace Illuminate\Database\Query\Grammars;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinLateralClause;
use RuntimeException;

class MariaDbGrammar extends MySqlGrammar
{
    /**
     * Compile an insert statement with a returning clause into SQL.
     *
     * @return string
     */
    public function compileInsertReturning(Builder $query, array $values, array $returning)
    {
        return $this->compileInsert($query, $values).' returning '.$this->columnize($returning);
    }

    /**
     * Determine if the grammar supports insert statements with a returning clause.
     *
     * @return bool
     */
    public function supportsInsertReturning()
    {
        return version_compare($this->connection->getServerVersion(), '10.5.0', '>=');
    }

    /**
     * Compile an insert or ignore statement with a returning clause into SQL.
     *
     * @return string
     *
     * @throws \RuntimeException
     */
    public function compileInsertOrIgnoreReturning(Builder $query, array $values, array $returning, ?array $uniqueBy)
    {
        if ($uniqueBy !== null) {
            throw new RuntimeException('This database engine does not support unique columns for insert or ignore with returning.');
        }

        return $this->compileInsertOrIgnore($query, $values).' returning '.$this->columnize($returning);
    }

    /**
     * Compile a "lateral join" clause.
     *
     * @throws \RuntimeException
     */
    public function compileJoinLateral(JoinLateralClause $join, string $expression): string
    {
        throw new RuntimeException('This database engine does not support lateral joins.');
    }

    /**
     * Compile a "JSON value cast" statement into SQL.
     *
     * @param  string  $value
     * @return string
     */
    public function compileJsonValueCast($value)
    {
        return "json_query({$value}, '$')";
    }

    /**
     * Compile a query to get the number of open connections for a database.
     *
     * @return string
     */
    public function compileThreadCount()
    {
        return 'select variable_value as `Value` from information_schema.global_status where variable_name = \'THREADS_CONNECTED\'';
    }

    /**
     * Compile a vector distance expression for the given column.
     *
     * @param  string  $column
     * @return string
     */
    public function compileVectorDistanceExpression($column)
    {
        return "vec_distance_cosine({$this->wrap($column)}, vec_fromtext(?))";
    }

    /**
     * Determine if the grammar supports vector distance queries.
     *
     * @return bool
     */
    public function supportsVectorDistance()
    {
        return true;
    }

    /**
     * Determine whether to use a legacy group limit clause for MySQL < 8.0.
     *
     * @return bool
     */
    public function useLegacyGroupLimit(Builder $query)
    {
        return false;
    }

    /**
     * Wrap the given JSON selector.
     *
     * @param  string  $value
     * @return string
     */
    protected function wrapJsonSelector($value)
    {
        [$field, $path] = $this->wrapJsonFieldAndPath($value);

        // json_value() returns null for objects and arrays, so fall back to json_query()...
        return 'coalesce(json_value('.$field.$path.'), json_query('.$field.$path.'))';
    }
}
