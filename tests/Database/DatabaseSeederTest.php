<?php

namespace Illuminate\Tests\Database;

use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Database\Seeder;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\OutputInterface;

class TestSeeder extends Seeder
{
    public function run()
    {
        //
    }
}

class TestDepsSeeder extends Seeder
{
    public function run(Container $someDependency, $someParam = '')
    {
        //
    }
}

class DatabaseSeederTest extends TestCase
{
    use VerifiesDoubles;

    public function testCallResolveTheClassAndCallsRun(): void
    {
        $seeder = new TestSeeder;
        $container = Double::for(Container::class, override: true);
        $seeder->setContainer($container->instance());
        $output = Double::for(OutputInterface::class);
        $output->expects('writeln')->times(3);
        $command = Double::for(Command::class);
        $command->expects('getOutput')->times(3)->returns($output);
        $seeder->setCommand($command);
        $child = Double::for(Seeder::class);
        $container->expects('make')->with('ClassName')->returns($child);
        $child->expects('setContainer')->with($container->instance())->returns($child);
        $child->expects('setCommand')->with($command)->returns($child);
        $child->expects('__invoke');

        $seeder->call('ClassName');
    }

    public function testSetContainer(): void
    {
        $seeder = new TestSeeder;
        $container = new Container;
        $this->assertEquals($seeder->setContainer($container), $seeder);
    }

    public function testSetCommand(): void
    {
        $seeder = new TestSeeder;
        $command = new Command;
        $this->assertEquals($seeder->setCommand($command), $seeder);
    }

    public function testInjectDependenciesOnRunMethod(): void
    {
        $container = Double::for(Container::class, override: true);
        $container->expects('call');

        $seeder = new TestDepsSeeder;
        $seeder->setContainer($container->instance());

        $seeder->__invoke();

        $container->received('call')->times(1)->with([$seeder, 'run'], []);
    }

    public function testSendParamsOnCallMethodWithDeps(): void
    {
        $container = Double::for(Container::class, override: true);
        $container->expects('call');

        $seeder = new TestDepsSeeder;
        $seeder->setContainer($container->instance());

        $seeder->__invoke(['test1', 'test2']);

        $container->received('call')->times(1)->with([$seeder, 'run'], ['test1', 'test2']);
    }
}
