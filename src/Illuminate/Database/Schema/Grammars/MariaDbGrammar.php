<?php

namespace Illuminate\Database\Schema\Grammars;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Fluent;

class MariaDbGrammar extends MySqlGrammar
{
    /**
     * Compile the query to determine the columns.
     *
     * MariaDB stores JSON columns as LONGTEXT with a JSON_VALID check constraint.
     *
     * @param  string|null  $schema
     * @param  string  $table
     * @return string
     */
    public function compileColumns($schema, $table)
    {
        $isJson = "c.data_type = 'longtext' and exists (select 1 from information_schema.check_constraints k "
            .'where k.constraint_schema = c.table_schema and k.table_name = c.table_name '
            ."and k.check_clause = concat('json_valid(`', replace(c.column_name, '`', '``'), '`)'))";

        return sprintf(
            "select c.column_name as `name`, if({$isJson}, 'json', c.data_type) as `type_name`, "
            ."if({$isJson}, 'json', c.column_type) as `type`, "
            .'c.collation_name as `collation`, c.is_nullable as `nullable`, '
            .'c.column_default as `default`, c.column_comment as `comment`, '
            .'c.generation_expression as `expression`, c.extra as `extra` '
            .'from information_schema.columns c where c.table_schema = %s and c.table_name = %s '
            .'order by c.ordinal_position asc',
            $schema ? $this->quoteString($schema) : 'schema()',
            $this->quoteString($table)
        );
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
     * @param  \Illuminate\Support\Fluent  $column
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
     * Create the column definition for an IPv4 address type.
     *
     * @param  \Illuminate\Support\Fluent  $column
     * @return string
     */
    protected function typeInet4(Fluent $column)
    {
        if (version_compare($this->connection->getServerVersion(), '10.10.0', '<')) {
            return parent::typeInet4($column);
        }

        return 'inet4';
    }

    /**
     * Create the column definition for an IPv6 address type.
     *
     * @param  \Illuminate\Support\Fluent  $column
     * @return string
     */
    protected function typeInet6(Fluent $column)
    {
        if (version_compare($this->connection->getServerVersion(), '10.5.0', '<')) {
            return parent::typeInet6($column);
        }

        return 'inet6';
    }

    /**
     * Create the column definition for a spatial Geometry type.
     *
     * @param  \Illuminate\Support\Fluent  $column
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
     * @param  \Illuminate\Database\Schema\Blueprint  $blueprint
     * @param  \Illuminate\Support\Fluent  $command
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
     * @param  \Illuminate\Database\Schema\Blueprint  $blueprint
     * @param  \Illuminate\Support\Fluent  $command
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
