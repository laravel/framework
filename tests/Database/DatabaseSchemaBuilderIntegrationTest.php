<?php

namespace Illuminate\Tests\Database;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

final class DatabaseSchemaBuilderIntegrationTest extends TestCase
{
    protected $db;

    /**
     * Bootstrap database.
     */
    protected function setUp(): void
    {
        $this->db = $db = new DB;

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $db->setAsGlobal();

        $container = new Container;
        $container->instance('db', $db->getDatabaseManager());
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
    }

    public function testHasColumnWithTablePrefix(): void
    {
        $this->db::connection()->setTablePrefix('test_');

        $this->db::connection()->getSchemaBuilder()->create('table1', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('name');
        });

        $this->assertTrue($this->db::connection()->getSchemaBuilder()->hasColumn('table1', 'name'));
    }

    public function testHasColumnAndIndexWithPrefixIndexDisabled(): void
    {
        $this->db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => 'example_',
            'prefix_indexes' => false,
        ]);

        $this->schemaBuilder()->create('table1', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('name')->index();
        });

        $this->assertTrue($this->schemaBuilder()->hasIndex('table1', 'table1_name_index'));
    }

    public function testHasColumnAndIndexWithPrefixIndexEnabled(): void
    {
        $this->db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => 'example_',
            'prefix_indexes' => true,
        ]);

        $this->schemaBuilder()->create('table1', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('name')->index();
        });

        $this->assertTrue($this->schemaBuilder()->hasIndex('table1', 'example_table1_name_index'));
    }

    public function testHasForeignKeyWithSQLiteForeignKeys(): void
    {
        $this->schemaBuilder()->create('users', function (Blueprint $table): void {
            $table->id();
        });

        $this->schemaBuilder()->create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->foreign('user_id', 'posts_user_id_foreign')->references('id')->on('users');
        });

        $this->assertTrue($this->schemaBuilder()->hasForeignKey('posts', ['user_id']));
        $this->assertFalse($this->schemaBuilder()->hasForeignKey('posts', ['missing_id']));
    }

    public function testHasForeignKeyCanMatchForeignKeyNamesAndColumns(): void
    {
        $builder = new ForeignKeySchemaBuilderStub([
            [
                'name' => 'posts_user_id_foreign',
                'columns' => ['user_id'],
            ],
        ]);

        $this->assertTrue($builder->hasForeignKey('posts', 'posts_user_id_foreign'));
        $this->assertTrue($builder->hasForeignKey('posts', ['user_id']));
        $this->assertFalse($builder->hasForeignKey('posts', 'posts_missing_foreign'));
        $this->assertFalse($builder->hasForeignKey('posts', ['missing_id']));
    }

    public function testDropColumnWithTablePrefix(): void
    {
        $this->db::connection()->setTablePrefix('test_');

        $this->schemaBuilder()->create('pandemic_table', function (Blueprint $table): void {
            $table->integer('id');
            $table->string('stay_home');
            $table->string('covid19');
            $table->string('wear_mask');
        });

        // drop single columns
        $this->assertTrue($this->schemaBuilder()->hasColumn('pandemic_table', 'stay_home'));
        $this->schemaBuilder()->dropColumns('pandemic_table', 'stay_home');
        $this->assertFalse($this->schemaBuilder()->hasColumn('pandemic_table', 'stay_home'));

        // drop multiple columns
        $this->assertTrue($this->schemaBuilder()->hasColumn('pandemic_table', 'covid19'));
        $this->schemaBuilder()->dropColumns('pandemic_table', ['covid19', 'wear_mask']);
        $this->assertFalse($this->schemaBuilder()->hasColumn('pandemic_table', 'wear_mask'));
        $this->assertFalse($this->schemaBuilder()->hasColumn('pandemic_table', 'covid19'));
    }

    private function schemaBuilder()
    {
        return $this->db::connection()->getSchemaBuilder();
    }
}

class ForeignKeySchemaBuilderStub extends Builder
{
    public function __construct(protected array $foreignKeys)
    {
        //
    }

    public function getForeignKeys($table): array
    {
        return $this->foreignKeys;
    }
}
