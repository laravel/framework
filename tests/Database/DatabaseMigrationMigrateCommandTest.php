<?php

namespace Illuminate\Tests\Database;

use Illuminate\Console\CommandMutex;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Illuminate\Database\Events\SchemaLoaded;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\SchemaState;
use Illuminate\Events\Dispatcher as EventsDispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Testing\Fakes\EventFake;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class DatabaseMigrationMigrateCommandTest extends TestCase
{
    use VerifiesDoubles;

    public function testBasicMigrationsCallMigratorWithProperArguments()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventsDispatcher;
        $command = new MigrateCommand;
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('hasRunAnyMigrations')->returns(true);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('run')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => false]);
        $migrator->expects('repositoryExists')->returns(true);

        $this->runCommand($command);
    }

    public function testMigrationsCanBeRunWithStoredSchema()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventFake(new EventsDispatcher);
        $command = new MigrateCommand;
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('hasRunAnyMigrations')->returns(false);
        $connection = Double::for(MySqlConnection::class);
        $migrator->expects('resolveConnection')->returns($connection);
        $connection->expects('getName')->returns('mysql');
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('deleteRepository');
        $schemaState = Double::for(SchemaState::class);
        $connection->expects('getSchemaState')->returns($schemaState);
        $schemaState->expects('handleOutputUsing')->returns($schemaState);
        $schemaState->expects('load')->with(__DIR__.'/Fixtures/schema.sql');
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('run')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => false]);
        $migrator->expects('repositoryExists')->returns(true);

        $this->runCommand($command, ['--schema-path' => __DIR__.'/Fixtures/schema.sql']);

        $dispatcher->assertDispatchedOnce(SchemaLoaded::class);
    }

    public function testMigrationRepositoryCreatedWhenNecessary()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventsDispatcher;
        $command = $this->getMockBuilder(MigrateCommand::class)->onlyMethods(['callSilent'])->getMock();
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('hasRunAnyMigrations')->returns(true);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('run')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => false]);
        $migrator->expects('repositoryExists')->returns(false);
        $command->expects($this->once())->method('callSilent')->with('migrate:install', []);

        $this->runCommand($command);
    }

    public function testTheCommandMayBePretended()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventsDispatcher;
        $command = new MigrateCommand;
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('hasRunAnyMigrations')->returns(true);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('run')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => true, 'step' => false]);
        $migrator->expects('repositoryExists')->returns(true);

        $this->runCommand($command, ['--pretend' => true]);
    }

    public function testTheDatabaseMayBeSet()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventsDispatcher;
        $command = new MigrateCommand;
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('hasRunAnyMigrations')->returns(true);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('run')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => false]);
        $migrator->expects('repositoryExists')->returns(true);

        $this->runCommand($command, ['--database' => 'foo']);
    }

    public function testStepMayBeSet()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventsDispatcher;
        $command = new MigrateCommand;
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('hasRunAnyMigrations')->returns(true);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('run')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => true]);
        $migrator->expects('repositoryExists')->returns(true);

        $this->runCommand($command, ['--step' => true]);
    }

    public function testSchemaOnlySkipsMigrations()
    {
        $migrator = Double::for(Migrator::class);
        $dispatcher = new EventsDispatcher;
        $command = new MigrateCommand;
        $app = new ApplicationDatabaseMigrationStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $app->instance(\Illuminate\Contracts\Events\Dispatcher::class, $dispatcher);
        $command->setLaravel($app);
        $migrator->expects('hasRunAnyMigrations')->returns(true);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('repositoryExists')->returns(true);

        $this->runCommand($command, ['--schema-only' => true]);

        $migrator->received('run')->never();
    }

    protected function runCommand($command, $input = [])
    {
        return $command->run(new ArrayInput($input), new NullOutput);
    }
}

class ApplicationDatabaseMigrationStub extends Application
{
    public function __construct(array $data = [])
    {
        $mutex = Double::for(CommandMutex::class);
        $mutex->allows('create')->returns(true);
        $this->instance(CommandMutex::class, $mutex);

        foreach ($data as $abstract => $instance) {
            $this->instance($abstract, $instance);
        }
    }

    public function environment(...$environments): string
    {
        return 'development';
    }
}
