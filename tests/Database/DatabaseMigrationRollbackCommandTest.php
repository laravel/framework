<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Console\Migrations\RollbackCommand;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class DatabaseMigrationRollbackCommandTest extends TestCase
{
    use VerifiesDoubles;

    public function testRollbackCommandCallsMigratorWithProperArguments()
    {
        $migrator = Double::for(Migrator::class);
        $command = new RollbackCommand;
        $app = new ApplicationDatabaseRollbackStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('rollback')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => 0, 'batch' => 0]);

        $this->runCommand($command);
    }

    public function testRollbackCommandCallsMigratorWithStepOption()
    {
        $migrator = Double::for(Migrator::class);
        $command = new RollbackCommand;
        $app = new ApplicationDatabaseRollbackStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('rollback')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => false, 'step' => 2, 'batch' => 0]);

        $this->runCommand($command, ['--step' => 2]);
    }

    public function testRollbackCommandCanBePretended()
    {
        $migrator = Double::for(Migrator::class);
        $command = new RollbackCommand;
        $app = new ApplicationDatabaseRollbackStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('rollback')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => true, 'step' => 0, 'batch' => 0]);

        $this->runCommand($command, ['--pretend' => true, '--database' => 'foo']);
    }

    public function testRollbackCommandCanBePretendedWithStepOption()
    {
        $migrator = Double::for(Migrator::class);
        $command = new RollbackCommand;
        $app = new ApplicationDatabaseRollbackStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('usingConnection')->resolves(function ($name, $callback) {
            return $callback();
        });
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('rollback')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], ['pretend' => true, 'step' => 2, 'batch' => 0]);

        $this->runCommand($command, ['--pretend' => true, '--database' => 'foo', '--step' => 2]);
    }

    protected function runCommand($command, $input = [])
    {
        return $command->run(new ArrayInput($input), new NullOutput);
    }
}

class ApplicationDatabaseRollbackStub extends Application
{
    public function __construct(array $data = [])
    {
        foreach ($data as $abstract => $instance) {
            $this->instance($abstract, $instance);
        }
    }

    public function environment(...$environments): string
    {
        return 'development';
    }
}
