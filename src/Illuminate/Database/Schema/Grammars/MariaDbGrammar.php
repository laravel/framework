<?php

namespace Illuminate\Database\Schema\Grammars;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Fluent;

class MariaDbGrammar extends MySqlGrammar
{
    /**
     * Compile the query to determine the columns.
     *
     * MariaDB stores JSON columns as LONGTEXT with a JSON_VALID check constraint. The check
     * constraints are read once, filtered by the given schema and table, since a lookup
     * per column scans the check constraints of every table in the schema.
     *
     * @param  string|null  $schema
     * @param  string  $table
     * @return string
     */
    public function compileColumns($schema, $table)
    {
        $schema = $schema ? $this->quoteString($schema) : 'schema()';
        $table = $this->quoteString($table);

        return "select c.column_name as `name`, if(k.check_clause is null, c.data_type, 'json') as `type_name`, "
            ."if(k.check_clause is null, c.column_type, 'json') as `type`, "
            .'c.collation_name as `collation`, c.is_nullable as `nullable`, '
            .'c.column_default as `default`, c.column_comment as `comment`, '
            .'c.generation_expression as `expression`, c.extra as `extra` '
            .'from information_schema.columns c left join (select distinct check_clause '
            ."from information_schema.check_constraints where constraint_schema = {$schema} and table_name = {$table}) k "
            ."on c.data_type = 'longtext' and k.check_clause = concat('json_valid(`', replace(c.column_name, '`', '``'), '`)') "
            ."where c.table_schema = {$schema} and c.table_name = {$table} "
            .'order by c.ordinal_position asc';
    }

    /** @inheritDoc */
    public function compileRenameColumn(Blueprint $blueprint, Fluent $command)
    {
        if (version_compare($this->connection->getServerVersion(), '10.5.2', '<')) {
            return $this->compileLegacyRenameColumn($blueprint, $command);
        }

        return parent::compileRenameColumn($blueprint, $command);
    }

    /**
     * Create the column definition for a uuid type.
     *
     * @return string
     */
    protected function typeUuid(Fluent $column)
    {
        if (version_compare($this->connection->getServerVersion(), '10.7.0', '<')) {
            return 'char(36)';
        }

        return 'uuid';
    }

    /**
     * Create the column definition for a spatial Geometry type.
     *
     * @return string
     */
    protected function typeGeometry(Fluent $column)
    {
        $subtype = $column->subtype ? strtolower($column->subtype) : null;

        if (! in_array($subtype, ['point', 'linestring', 'polygon', 'geometrycollection', 'multipoint', 'multilinestring', 'multipolygon'])) {
            $subtype = null;
        }

        return sprintf('%s%s',
            $subtype ?? 'geometry',
            $column->srid ? ' ref_system_id='.$column->srid : ''
        );
    }

    /**
     * Compile a vector index key command.
     *
     * @return string
     */
    public function compileVectorIndex(Blueprint $blueprint, Fluent $command)
    {
        return sprintf(
            'alter table %s add %s %s(%s) %s%s',
            $this->wrapTable($blueprint),
            'vector index',
            $this->wrap($command->index),
            $this->columnize($command->columns),
            $command->operatorClass ?? '',
            $command->lock ? ', lock='.$command->lock : ''
        );
    }

    /**
     * Compile a drop vector index command.
     *
     * @return string
     */
    public function compileDropVectorIndex(Blueprint $blueprint, Fluent $command)
    {
        return $this->compileDropIndex($blueprint, $command);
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

        return 'json_value('.$field.$path.')';
    }
}
