<?php

namespace Illuminate\Tests\Console;

use Illuminate\Cache\Repository;
use Illuminate\Cache\StorageStore;
use Illuminate\Console\CacheCommandMutex;
use Illuminate\Console\Command;
use Illuminate\Console\CommandMutex;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Foundation\Application;
use Illuminate\Tests\Cache\Fixtures\ArrayFilesystem;
use Illuminate\Tests\Console\Fixtures\FakeCacheFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class CommandMutexTest extends TestCase
{
    private ?Command $command = null;

    /**
     * @var CommandMutex
     */
    private ?CacheCommandMutex $commandMutex = null;

    protected function setUp(): void
    {
        $this->command = new class extends Command implements Isolatable
        {
            public $ran = 0;

            public function __invoke(): void
            {
                $this->ran++;
            }
        };

        $this->commandMutex = new CacheCommandMutex(new FakeCacheFactory(
            new Repository(new StorageStore(new ArrayFilesystem, 'cache'))
        ));

        $app = new Application;
        $app->instance(CommandMutex::class, $this->commandMutex);
        $this->command->setLaravel($app);
    }

    public function testCanRunIsolatedCommandIfNotBlocked(): void
    {
        $this->runCommand();

        $this->assertEquals(1, $this->command->ran);
    }

    public function testCannotRunIsolatedCommandIfBlocked(): void
    {
        $this->commandMutex->create($this->command);

        $this->runCommand();

        $this->assertEquals(0, $this->command->ran);
    }

    public function testCanRunCommandAgainAfterOtherCommandFinished(): void
    {
        $this->runCommand();
        $this->runCommand();

        $this->assertEquals(2, $this->command->ran);
    }

    public function testCanRunCommandAgainNonAutomated(): void
    {
        $this->commandMutex->create($this->command);

        $this->runCommand(false);

        $this->assertEquals(1, $this->command->ran);
    }

    protected function runCommand($withIsolated = true): void
    {
        $input = new ArrayInput(['--isolated' => $withIsolated]);
        $output = new NullOutput;
        $this->command->run($input, $output);
    }
}
