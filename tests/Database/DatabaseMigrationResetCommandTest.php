<?php

namespace Illuminate\Tests\Database;

use Closure;
use Illuminate\Database\Console\Migrations\ResetCommand;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class DatabaseMigrationResetCommandTest extends TestCase
{
    use VerifiesDoubles;

    protected function tearDown(): void
    {
        ResetCommand::prohibit(false);
    }

    public function testResetCommandCallsMigratorWithProperArguments()
    {
        $migrator = Double::for(Migrator::class);
        $command = new ResetCommand;
        $app = new ApplicationDatabaseResetStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('usingConnection')->with(null, Argument::type(Closure::class))->resolves(function ($connection, $callback): void {
            $callback();
        });
        $migrator->expects('repositoryExists')->returns(true);
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('reset')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], false);

        $this->runCommand($command);
    }

    public function testResetCommandCanBePretended()
    {
        $migrator = Double::for(Migrator::class);
        $command = new ResetCommand;
        $app = new ApplicationDatabaseResetStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);
        $migrator->expects('paths')->returns([]);
        $migrator->expects('usingConnection')->with('foo', Argument::type(Closure::class))->resolves(function ($connection, $callback): void {
            $callback();
        });
        $migrator->expects('repositoryExists')->returns(true);
        $migrator->expects('setOutput')->returns($migrator);
        $migrator->expects('reset')->with([__DIR__.DIRECTORY_SEPARATOR.'migrations'], true);

        $this->runCommand($command, ['--pretend' => true, '--database' => 'foo']);
    }

    public function testRefreshCommandExitsWhenProhibited()
    {
        $migrator = Double::for(Migrator::class);
        $command = new ResetCommand;

        $app = new ApplicationDatabaseResetStub(['path.database' => __DIR__]);
        $app->useDatabasePath(__DIR__);
        $app->instance(Migrator::class, $migrator);
        $command->setLaravel($app);

        ResetCommand::prohibit();

        $code = $this->runCommand($command);

        $this->assertSame(1, $code);

        $migrator->received('paths')->never();
    }

    protected function runCommand($command, $input = [])
    {
        return $command->run(new ArrayInput($input), new NullOutput);
    }
}

class ApplicationDatabaseResetStub extends Application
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
