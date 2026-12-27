<?php

namespace Illuminate\Tests\Integration\Database\Sqlite;

use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\RequiresDatabase;
use Orchestra\Testbench\TestCase;

#[RequiresDatabase('sqlite')]
final class DatabaseSchemaBuilderTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'database.connections.sqlite-with-prefix' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => 'example_',
                'prefix_indexes' => false,
            ],
            'database.connections.sqlite-with-indexed-prefix' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => 'example_',
                'prefix_indexes' => true,
            ],
        ]);
    }

    public function testDropAllTablesWorksWithForeignKeys(): void
    {
        Schema::create('table1', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('name');
        });

        Schema::create('table2', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('user_id');
            $table->foreign('user_id')->references('id')->on('table1');
        });

        $this->assertTrue(Schema::hasTable('table1'));
        $this->assertTrue(Schema::hasTable('table2'));

        Schema::dropAllTables();

        $this->assertFalse(Schema::hasTable('table1'));
        $this->assertFalse(Schema::hasTable('table2'));
    }

    public function testHasColumnAndIndexWithPrefixIndexDisabled(): void
    {
        $connection = DB::connection('sqlite-with-prefix');

        Schema::connection('sqlite-with-prefix')->create('table1', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('name')->index();
        });

        $indexes = array_column($connection->getSchemaBuilder()->getIndexes('table1'), 'name');

        $this->assertContains('table1_name_index', $indexes, 'name');
    }

    public function testHasColumnAndIndexWithPrefixIndexEnabled(): void
    {
        $connection = DB::connection('sqlite-with-indexed-prefix');

        Schema::connection('sqlite-with-indexed-prefix')->create('table1', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('name')->index();
        });

        $indexes = array_column($connection->getSchemaBuilder()->getIndexes('table1'), 'name');

        $this->assertContains('example_table1_name_index', $indexes);
    }

    public function testAlterTableAddForeignKeyWithPrefix(): void
    {
        $schema = Schema::connection('sqlite-with-prefix');

        $schema->create('table1', function (Blueprint $table): void {
            $table->id();
        });

        $schema->create('table2', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('table1');
        });

        $schema->table('table2', function (Blueprint $table): void {
            $table->foreignId('moderator_id')->constrained('table1');
        });

        $foreignKeys = collect($schema->getForeignKeys('table2'));

        $this->assertTrue($foreignKeys->contains(
            fn ($fk): bool => $fk['foreign_table'] === 'example_table1' &&
                $fk['foreign_columns'] === ['id'] &&
                $fk['columns'] === ['author_id'])
        );

        $this->assertTrue($foreignKeys->contains(
            fn ($fk): bool => $fk['foreign_table'] === 'example_table1' &&
                $fk['foreign_columns'] === ['id'] &&
                $fk['columns'] === ['moderator_id'])
        );
    }

    public function testAlterTableWithForeignKeyToTableNameThatNeedsQuoting(): void
    {
        Schema::create('group', function (Blueprint $table): void {
            $table->id();
        });

        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('group');
            $table->string('name');
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
        });

        $this->assertTrue(collect(Schema::getForeignKeys('members'))->contains(
            fn ($fk): bool => $fk['foreign_table'] === 'group' &&
                $fk['foreign_columns'] === ['id'] &&
                $fk['columns'] === ['group_id']
        ));
    }

    public function testAlterTableAddForeignKeyWithExpressionDefault(): void
    {
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->json('flags')->default(new Expression('(JSON_ARRAY())'));
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->foreignId('item_id')->nullable()->constrained('items');
        });

        $this->assertTrue(collect(Schema::getForeignKeys('items'))->contains(
            fn ($fk): bool => $fk['foreign_table'] === 'items' &&
                $fk['foreign_columns'] === ['id'] &&
                $fk['columns'] === ['item_id']
        ));

        $columns = Schema::getColumns('items');

        $this->assertTrue(collect($columns)->contains(
            fn ($column): bool => $column['name'] === 'flags' && $column['default'] === 'JSON_ARRAY()'
        ));

        $this->assertTrue(collect($columns)->contains(fn ($column): bool => $column['name'] === 'item_id' && $column['nullable']));
    }

    public function testAlteringTablePreservesNestedGeneratedColumnExpressions(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->string('name');
            $table->string('code');
            $table->string('normalized_code')->storedAs("upper(nullif(trim(code), ''))")->unique();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
        });

        DB::table('products')->insert(['code' => 'abc ']);

        $this->assertSame('ABC', DB::table('products')->value('normalized_code'));

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('products')->insert(['code' => ' ABC']);
    }
}
