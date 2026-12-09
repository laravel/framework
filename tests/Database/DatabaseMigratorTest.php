<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class DatabaseMigratorTest extends TestCase
{
    use VerifiesDoubles;

    protected function tearDown(): void
    {
        (new ReflectionProperty(Migrator::class, 'connectionResolverCallback'))->setValue(null, null);
    }

    public function testResolveConnectionUsesDirectVariantWhenConfigured(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->connections['pgsql'] = new DatabaseMigratorTestConnection(true);
        $resolver->connections['pgsql::direct'] = $directConnection = new DatabaseMigratorTestConnection(false);

        $this->assertSame($directConnection, $this->migrator($resolver)->resolveConnection('pgsql'));
    }

    public function testResolveConnectionLeavesExplicitSuffixesUntouched(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->connections['pgsql::write'] = $connection = new DatabaseMigratorTestConnection(false);

        $this->assertSame($connection, $this->migrator($resolver)->resolveConnection('pgsql::write'));
    }

    public function testResolveConnectionPassesThroughWhenDirectConnectionIsNotConfigured(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->connections['sqlite'] = $connection = new DatabaseMigratorTestConnection(false);

        $this->assertSame($connection, $this->migrator($resolver)->resolveConnection('sqlite'));
    }

    public function testCustomConnectionResolverCallbackKeepsPriority(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $connection = new Connection(new PDO('sqlite::memory:'));

        Migrator::resolveConnectionsUsing(function ($resolver, $name) use ($connection) {
            $this->assertSame('pgsql', $name);

            return $connection;
        });

        $this->assertSame($connection, $this->migrator($resolver)->resolveConnection('pgsql'));
    }

    public function testSetConnectionUsesDirectVariantForRepositoryAndDefaultConnection(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->connections['pgsql'] = new DatabaseMigratorTestConnection(true);
        $repository = new DatabaseMigratorTestRepository;

        $migrator = $this->migrator($resolver, $repository);
        $migrator->setConnection('pgsql');

        $this->assertSame('pgsql::direct', $migrator->getConnection());
        $this->assertSame('pgsql::direct', $resolver->getDefaultConnection());
        $this->assertSame('pgsql::direct', $repository->source);
    }

    public function testSetConnectionNullPreservesDefaultConnectionBehaviorWithoutDirectConnection(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->default = 'sqlite';
        $resolver->connections['sqlite'] = new DatabaseMigratorTestConnection(false);
        $repository = new DatabaseMigratorTestRepository;

        $migrator = $this->migrator($resolver, $repository);
        $migrator->setConnection(null);

        $this->assertNull($migrator->getConnection());
        $this->assertSame('sqlite', $resolver->getDefaultConnection());
        $this->assertNull($repository->source);
    }

    public function testSetConnectionNullUsesDirectVariantWhenDefaultConnectionHasDirectConnection(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->default = 'pgsql';
        $resolver->connections['pgsql'] = new DatabaseMigratorTestConnection(true);
        $repository = new DatabaseMigratorTestRepository;

        $migrator = $this->migrator($resolver, $repository);
        $migrator->setConnection(null);

        $this->assertSame('pgsql::direct', $migrator->getConnection());
        $this->assertSame('pgsql::direct', $resolver->getDefaultConnection());
        $this->assertSame('pgsql::direct', $repository->source);
    }

    public function testRunMethodPreservesDirectConnectionName(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $migrator = $this->migrator($resolver);
        $connection = Double::for(Connection::class);
        $connection->expects('getNameWithReadWriteType')->returns('pgsql::direct');

        $migration = new class($resolver, $this)
        {
            public function __construct(public $resolver, public $test)
            {
                //
            }

            public function up()
            {
                $this->test->assertSame('pgsql::direct', $this->resolver->getDefaultConnection());
            }
        };

        $migrator->runMethodPublic($connection, $migration, 'up');

        $this->assertSame('pgsql', $resolver->getDefaultConnection());
    }

    public function testUsingConnectionRestoresOriginalDefaultConnectionWithoutReroutingToDirect(): void
    {
        $resolver = new DatabaseMigratorTestResolver;
        $resolver->connections['pgsql'] = new DatabaseMigratorTestConnection(true);

        $repository = new DatabaseMigratorTestRepository;
        $migrator = $this->migrator($resolver, $repository);

        $migrator->usingConnection(null, function () use ($migrator, $resolver, $repository): void {
            $this->assertSame('pgsql::direct', $migrator->getConnection());
            $this->assertSame('pgsql::direct', $resolver->getDefaultConnection());
            $this->assertSame('pgsql::direct', $repository->source);
        });

        $this->assertNull($migrator->getConnection());
        $this->assertSame('pgsql', $resolver->getDefaultConnection());
        $this->assertNull($repository->source);
    }

    protected function migrator($resolver, $repository = null)
    {
        return new DatabaseMigratorTestMigrator(
            $repository ?: new DatabaseMigratorTestRepository,
            $resolver,
            new Filesystem
        );
    }
}

class DatabaseMigratorTestMigrator extends Migrator
{
    public function runMethodPublic($connection, $migration, $method)
    {
        return $this->runMethod($connection, $migration, $method);
    }
}

class DatabaseMigratorTestResolver implements ConnectionResolverInterface
{
    public $default = 'pgsql';

    public $connections = [];

    public function connection($name = null)
    {
        return $this->connections[$name ?? $this->default];
    }

    public function getDefaultConnection()
    {
        return $this->default;
    }

    public function setDefaultConnection($name)
    {
        $this->default = $name;
    }
}

class DatabaseMigratorTestConnection extends Connection
{
    public function __construct(protected $hasDirectConnection)
    {
        //
    }

    public function hasDirectConnection()
    {
        return $this->hasDirectConnection;
    }
}

class DatabaseMigratorTestRepository implements MigrationRepositoryInterface
{
    public $source;

    public function getRan()
    {
        //
    }

    public function getMigrations($steps)
    {
        //
    }

    public function getMigrationsByBatch($batch)
    {
        //
    }

    public function getLast()
    {
        //
    }

    public function getMigrationBatches()
    {
        //
    }

    public function log($file, $batch)
    {
        //
    }

    public function delete($migration)
    {
        //
    }

    public function getNextBatchNumber()
    {
        //
    }

    public function createRepository()
    {
        //
    }

    public function deleteRepository()
    {
        //
    }

    public function repositoryExists()
    {
        //
    }

    public function setSource($name)
    {
        $this->source = $name;
    }
}
