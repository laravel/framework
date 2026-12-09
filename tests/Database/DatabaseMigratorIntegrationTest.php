<?php

namespace Illuminate\Tests\Database;

use Illuminate\Console\OutputStyle;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Str;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class DatabaseMigratorIntegrationTest extends TestCase
{
    use VerifiesDoubles;

    protected $db;
    protected $migrator;

    /**
     * Bootstrap Eloquent.
     */
    protected function setUp(): void
    {
        $this->db = $db = new DB;

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ], 'sqlite2');

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ], 'sqlite3');

        $db->setAsGlobal();

        $container = new Container;
        $container->instance('db', $db->getDatabaseManager());
        $container->bind('db.schema', function ($app) {
            return $app['db']->connection()->getSchemaBuilder();
        });

        Facade::setFacadeApplication($container);

        $this->migrator = new Migrator(
            $repository = new DatabaseMigrationRepository($db->getDatabaseManager(), 'migrations'),
            $db->getDatabaseManager(),
            new Filesystem
        );

        $output = Double::for(OutputStyle::class);
        $output->allows('write');
        $output->allows('writeln');
        $output->allows('newLinesWritten');

        $this->migrator->setOutput($output);

        if (! $repository->repositoryExists()) {
            $repository->createRepository();
        }

        $repository2 = new DatabaseMigrationRepository($db->getDatabaseManager(), 'migrations');
        $repository2->setSource('sqlite2');

        if (! $repository2->repositoryExists()) {
            $repository2->createRepository();
        }
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
    }

    public function testBasicMigrationOfSingleFolder(): void
    {
        $ran = $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);

        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));

        $this->assertStringContainsString('users', $ran[0]);
        $this->assertStringContainsString('password_resets', $ran[1]);
    }

    public function testMigrationsDefaultConnectionCanBeChanged(): void
    {
        $ran = $this->migrator->usingConnection('sqlite2', function () {
            return $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqllite3']);
        });

        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));
        $this->assertTrue($this->db::schema('sqlite2')->hasTable('users'));
        $this->assertTrue($this->db::schema('sqlite2')->hasTable('password_resets'));
        $this->assertFalse($this->db::schema('sqlite3')->hasTable('users'));
        $this->assertFalse($this->db::schema('sqlite3')->hasTable('password_resets'));

        $this->assertTrue(Str::contains($ran[0], 'users'));
        $this->assertTrue(Str::contains($ran[1], 'password_resets'));
    }

    public function testMigrationsCanEachDefineConnection(): void
    {
        $ran = $this->migrator->run([__DIR__.'/Fixtures/migrations/connection_configured']);

        $this->assertFalse($this->db::schema()->hasTable('failed_jobs'));
        $this->assertFalse($this->db::schema()->hasTable('jobs'));
        $this->assertFalse($this->db::schema('sqlite2')->hasTable('failed_jobs'));
        $this->assertFalse($this->db::schema('sqlite2')->hasTable('jobs'));
        $this->assertTrue($this->db::schema('sqlite3')->hasTable('failed_jobs'));
        $this->assertTrue($this->db::schema('sqlite3')->hasTable('jobs'));

        $this->assertTrue(Str::contains($ran[0], 'failed_jobs'));
        $this->assertTrue(Str::contains($ran[1], 'jobs'));
    }

    public function testMigratorCannotChangeDefinedMigrationConnection(): void
    {
        $ran = $this->migrator->usingConnection('sqlite2', function () {
            return $this->migrator->run([__DIR__.'/Fixtures/migrations/connection_configured']);
        });

        $this->assertFalse($this->db::schema()->hasTable('failed_jobs'));
        $this->assertFalse($this->db::schema()->hasTable('jobs'));
        $this->assertFalse($this->db::schema('sqlite2')->hasTable('failed_jobs'));
        $this->assertFalse($this->db::schema('sqlite2')->hasTable('jobs'));
        $this->assertTrue($this->db::schema('sqlite3')->hasTable('failed_jobs'));
        $this->assertTrue($this->db::schema('sqlite3')->hasTable('jobs'));

        $this->assertTrue(Str::contains($ran[0], 'failed_jobs'));
        $this->assertTrue(Str::contains($ran[1], 'jobs'));
    }

    public function testMigrationsCanBeRolledBack(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $rolledBack = $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one']);
        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));

        $this->assertStringContainsString('password_resets', $rolledBack[0]);
        $this->assertStringContainsString('users', $rolledBack[1]);
    }

    public function testMigrationsCanBeResetUsingAnString(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $rolledBack = $this->migrator->reset(__DIR__.'/Fixtures/migrations/one');
        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));

        $this->assertStringContainsString('password_resets', $rolledBack[0]);
        $this->assertStringContainsString('users', $rolledBack[1]);
    }

    public function testMigrationsCanBeResetUsingAnArray(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $rolledBack = $this->migrator->reset([__DIR__.'/Fixtures/migrations/one']);
        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));

        $this->assertStringContainsString('password_resets', $rolledBack[0]);
        $this->assertStringContainsString('users', $rolledBack[1]);
    }

    public function testNoErrorIsThrownWhenNoOutstandingMigrationsExist(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);
    }

    public function testNoErrorIsThrownWhenNothingToRollback(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one']);
        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));
        $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one']);
    }

    public function testMigrationsCanRunAcrossMultiplePaths(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one', __DIR__.'/Fixtures/migrations/two']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $this->assertTrue($this->db::schema()->hasTable('flights'));
    }

    public function testMigrationsCanBeRolledBackAcrossMultiplePaths(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one', __DIR__.'/Fixtures/migrations/two']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $this->assertTrue($this->db::schema()->hasTable('flights'));
        $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one', __DIR__.'/Fixtures/migrations/two']);
        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));
        $this->assertFalse($this->db::schema()->hasTable('flights'));
    }

    public function testMigrationsCanBeResetAcrossMultiplePaths(): void
    {
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one', __DIR__.'/Fixtures/migrations/two']);
        $this->assertTrue($this->db::schema()->hasTable('users'));
        $this->assertTrue($this->db::schema()->hasTable('password_resets'));
        $this->assertTrue($this->db::schema()->hasTable('flights'));
        $this->migrator->reset([__DIR__.'/Fixtures/migrations/one', __DIR__.'/Fixtures/migrations/two']);
        $this->assertFalse($this->db::schema()->hasTable('users'));
        $this->assertFalse($this->db::schema()->hasTable('password_resets'));
        $this->assertFalse($this->db::schema()->hasTable('flights'));
    }

    public function testMigrationsCanBeProperlySortedAcrossMultiplePaths(): void
    {
        $paths = [__DIR__.'/Fixtures/migrations/multi_path/vendor', __DIR__.'/Fixtures/migrations/multi_path/app'];

        $migrationsFilesFullPaths = array_values($this->migrator->getMigrationFiles($paths));

        $expected = [
            __DIR__.'/Fixtures/migrations/multi_path/app/2016_01_01_000000_create_users_table.php', // This file was not created on the "vendor" directory on purpose
            __DIR__.'/Fixtures/migrations/multi_path/vendor/2016_01_01_200000_create_flights_table.php', // This file was not created on the "app" directory on purpose
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000001_rename_table_one.php',
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000002_rename_table_two.php',
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000003_rename_table_three.php',
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000004_rename_table_four.php',
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000005_create_table_one.php',
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000006_create_table_two.php',
            __DIR__.'/Fixtures/migrations/multi_path/vendor/2019_08_08_000007_create_table_three.php', // This file was not created on the "app" directory on purpose
            __DIR__.'/Fixtures/migrations/multi_path/app/2019_08_08_000008_create_table_four.php',
        ];

        $this->assertEquals($expected, $migrationsFilesFullPaths);
    }

    public function testConnectionPriorToMigrationIsNotChangedAfterMigration(): void
    {
        $this->migrator->setConnection('default');
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->assertSame('default', $this->migrator->getConnection());
    }

    public function testConnectionPriorToMigrationIsNotChangedAfterRollback(): void
    {
        $this->migrator->setConnection('default');
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->assertSame('default', $this->migrator->getConnection());
    }

    public function testConnectionPriorToMigrationIsNotChangedWhenNoOutstandingMigrationsExist(): void
    {
        $this->migrator->setConnection('default');
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->migrator->setConnection('default');
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->assertSame('default', $this->migrator->getConnection());
    }

    public function testConnectionPriorToMigrationIsNotChangedWhenNothingToRollback(): void
    {
        $this->migrator->setConnection('default');
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->migrator->rollback([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->assertSame('default', $this->migrator->getConnection());
    }

    public function testConnectionPriorToMigrationIsNotChangedAfterMigrateReset(): void
    {
        $this->migrator->setConnection('default');
        $this->migrator->run([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->migrator->reset([__DIR__.'/Fixtures/migrations/one'], ['database' => 'sqlite2']);
        $this->assertSame('default', $this->migrator->getConnection());
    }
}
