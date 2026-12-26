<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Console\Migrations\InstallCommand;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Foundation\Application;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class DatabaseMigrationInstallCommandTest extends TestCase
{
    use VerifiesDoubles;

    public function testFireCallsRepositoryToInstall()
    {
        $repo = Double::for(MigrationRepositoryInterface::class);
        $command = new InstallCommand;
        $app = new Application;
        $app->instance(MigrationRepositoryInterface::class, $repo);
        $command->setLaravel($app);
        $repo->expects('setSource')->with('foo');
        $repo->expects('createRepository');
        $repo->expects('repositoryExists')->returns(false);

        $this->runCommand($command, ['--database' => 'foo']);
    }

    public function testFireCallsRepositoryToInstallExists()
    {
        $repo = Double::for(MigrationRepositoryInterface::class);
        $command = new InstallCommand;
        $app = new Application;
        $app->instance(MigrationRepositoryInterface::class, $repo);
        $command->setLaravel($app);
        $repo->expects('setSource')->with('foo');
        $repo->expects('repositoryExists')->returns(true);

        $this->runCommand($command, ['--database' => 'foo']);
    }

    protected function runCommand($command, $options = [])
    {
        return $command->run(new ArrayInput($options), new NullOutput);
    }
}
