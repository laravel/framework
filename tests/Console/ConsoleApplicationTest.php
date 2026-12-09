<?php

namespace Illuminate\Tests\Console;

use Composer\Autoload\ClassLoader;
use Illuminate\Console\Application;
use Illuminate\Console\Command;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Events\Dispatcher as EventsDispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application as FoundationApplication;
use Illuminate\Foundation\Console\Kernel;
use Illuminate\Tests\Console\Fixtures\FakeCommandWithArrayInputPrompting;
use Illuminate\Tests\Console\Fixtures\FakeCommandWithInputPrompting;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use Laravel\Prompts\Prompt;
use Orchestra\Testbench\Foundation\Application as Testbench;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\Console\Output\NullOutput;
use Throwable;

use function Illuminate\Filesystem\join_paths;
use function Orchestra\Testbench\default_skeleton_path;

class ConsoleApplicationTest extends TestCase
{
    use VerifiesDoubles;

    protected function tearDown(): void
    {
        Prompt::setOutput(new NullOutput);
    }

    public function testAddSetsLaravelInstance(): void
    {
        $artisan = $this->getMockConsole(['addToParent']);
        $command = Double::for(Command::class);
        $command->expects('setLaravel')->with(Argument::type(ApplicationContract::class));
        $artisan->expects($this->once())->method('addToParent')->with($command)->willReturn($command);
        $result = $artisan->add($command);

        $this->assertSame($command, $result);
    }

    public function testLaravelNotSetOnSymfonyCommands(): void
    {
        $artisan = $this->getMockConsole(['addToParent']);
        $command = new SymfonyCommand('foo');
        $artisan->expects($this->once())->method('addToParent')->with($command)->willReturn($command);
        $result = $artisan->add($command);

        $this->assertSame($command, $result);
    }

    public function testResolveAddsCommandViaApplicationResolution(): void
    {
        $artisan = $this->getMockConsole(['addToParent']);
        $command = new SymfonyCommand('foo');
        $this->laravel->expects('make')->with('foo')->returns(new SymfonyCommand('foo'));
        $artisan->expects($this->once())->method('addToParent')->with($command)->willReturn($command);
        $result = $artisan->resolve('foo');

        $this->assertSame($command, $result);
    }

    public function testResolvingCommandsWithAliasViaAttribute(): void
    {
        $container = new FoundationApplication();
        $artisan = new Application($container, new EventsDispatcher($container), $container->version());
        $artisan->resolve(CommandWithAliasViaAttribute::class);
        $artisan->setContainerCommandLoader();

        $this->assertInstanceOf(CommandWithAliasViaAttribute::class, $artisan->get('command-name'));
        $this->assertInstanceOf(CommandWithAliasViaAttribute::class, $artisan->get('command-alias'));
        $this->assertArrayHasKey('command-name', $artisan->all());
        $this->assertArrayHasKey('command-alias', $artisan->all());
    }

    public function testResolvingCommandsWithAliasViaProperty(): void
    {
        $container = new FoundationApplication();
        $artisan = new Application($container, new EventsDispatcher($container), $container->version());
        $artisan->resolve(CommandWithAliasViaProperty::class);
        $artisan->setContainerCommandLoader();

        $this->assertInstanceOf(CommandWithAliasViaProperty::class, $artisan->get('command-name'));
        $this->assertInstanceOf(CommandWithAliasViaProperty::class, $artisan->get('command-alias'));
        $this->assertArrayHasKey('command-name', $artisan->all());
        $this->assertArrayHasKey('command-alias', $artisan->all());
    }

    public function testResolvingCommandsWithNoAliasViaAttribute(): void
    {
        $container = new FoundationApplication();
        $artisan = new Application($container, new EventsDispatcher($container), $container->version());
        $artisan->resolve(CommandWithNoAliasViaAttribute::class);
        $artisan->setContainerCommandLoader();

        $this->assertInstanceOf(CommandWithNoAliasViaAttribute::class, $artisan->get('command-name'));
        try {
            $artisan->get('command-alias');
            $this->fail();
        } catch (Throwable $e) {
            $this->assertInstanceOf(CommandNotFoundException::class, $e);
        }
        $this->assertArrayHasKey('command-name', $artisan->all());
        $this->assertArrayNotHasKey('command-alias', $artisan->all());
    }

    public function testResolvingCommandsWithNoAliasViaProperty(): void
    {
        $container = new FoundationApplication();
        $artisan = new Application($container, new EventsDispatcher($container), $container->version());
        $artisan->resolve(CommandWithNoAliasViaProperty::class);
        $artisan->setContainerCommandLoader();

        $this->assertInstanceOf(CommandWithNoAliasViaProperty::class, $artisan->get('command-name'));
        try {
            $artisan->get('command-alias');
            $this->fail();
        } catch (Throwable $e) {
            $this->assertInstanceOf(CommandNotFoundException::class, $e);
        }
        $this->assertArrayHasKey('command-name', $artisan->all());
        $this->assertArrayNotHasKey('command-alias', $artisan->all());
    }

    public function testCallFullyStringCommandLine(): void
    {
        $artisan = new Application(
            $app = new FoundationApplication,
            new EventsDispatcher($app),
            $app->version()
        );

        $codeOfCallingArrayInput = $artisan->call('help', [
            '--raw' => true,
            '--format' => 'txt',
            '--no-interaction' => true,
            '--env' => 'testing',
        ]);

        $outputOfCallingArrayInput = $artisan->output();

        $codeOfCallingStringInput = $artisan->call(
            'help --raw --format=txt --no-interaction --env=testing'
        );

        $outputOfCallingStringInput = $artisan->output();

        $this->assertSame($codeOfCallingArrayInput, $codeOfCallingStringInput);
        $this->assertSame($outputOfCallingArrayInput, $outputOfCallingStringInput);
    }

    public function testCommandInputPromptsWhenRequiredArgumentIsMissing(): void
    {
        $artisan = new Application(
            $laravel = new FoundationApplication(__DIR__),
            new EventsDispatcher($laravel),
            'testing'
        );

        $artisan->addCommands([$command = new FakeCommandWithInputPrompting()]);

        $command->setLaravel($laravel);

        $exitCode = $artisan->call('fake-command-for-testing');

        $this->assertTrue($command->prompted);
        $this->assertSame('foo', $command->argument('name'));
        $this->assertSame(0, $exitCode);
    }

    public function testCommandInputDoesntPromptWhenRequiredArgumentIsPassed(): void
    {
        $artisan = new Application(
            $laravel = new FoundationApplication(__DIR__),
            new EventsDispatcher($laravel),
            'testing'
        );

        $artisan->addCommands([$command = new FakeCommandWithInputPrompting()]);

        $exitCode = $artisan->call('fake-command-for-testing', [
            'name' => 'foo',
        ]);

        $this->assertFalse($command->prompted);
        $this->assertSame('foo', $command->argument('name'));
        $this->assertSame(0, $exitCode);
    }

    public function testCommandInputPromptsWhenRequiredArgumentsAreMissing(): void
    {
        $artisan = new Application(
            $laravel = new FoundationApplication(__DIR__),
            new EventsDispatcher($laravel),
            'testing'
        );

        $artisan->addCommands([$command = new FakeCommandWithArrayInputPrompting()]);

        $command->setLaravel($laravel);

        $exitCode = $artisan->call('fake-command-for-testing-array');

        $this->assertTrue($command->prompted);
        $this->assertSame(['foo'], $command->argument('names'));
        $this->assertSame(0, $exitCode);
    }

    public function testCommandInputDoesntPromptWhenRequiredArgumentsArePassed(): void
    {
        $artisan = new Application(
            $laravel = new FoundationApplication(__DIR__),
            new EventsDispatcher($laravel),
            'testing'
        );

        $artisan->addCommands([$command = new FakeCommandWithArrayInputPrompting()]);

        $exitCode = $artisan->call('fake-command-for-testing-array', [
            'names' => ['foo', 'bar', 'baz'],
        ]);

        $this->assertFalse($command->prompted);
        $this->assertSame(['foo', 'bar', 'baz'], $command->argument('names'));
        $this->assertSame(0, $exitCode);
    }

    public function testCallMethodCanCallArtisanCommandUsingCommandClassObject(): void
    {
        $artisan = new Application(
            $laravel = new FoundationApplication(__DIR__),
            new EventsDispatcher($laravel),
            'testing'
        );

        $artisan->addCommands([$command = new FakeCommandWithInputPrompting()]);

        $command->setLaravel($laravel);

        $exitCode = $artisan->call($command);

        $this->assertTrue($command->prompted);
        $this->assertSame('foo', $command->argument('name'));
        $this->assertSame(0, $exitCode);
    }

    #[RunInSeparateProcess]
    public function testLoadIgnoresTestFiles(): void
    {
        $files = new Filesystem;

        $files->ensureDirectoryExists(join_paths(default_skeleton_path(), 'app', 'Console', 'Commands'), 0755, true);

        try {
            $files->put(
                join_paths(default_skeleton_path(), 'app', 'Console', 'Commands', 'ExampleCommand.php'),
                '<?php namespace App\Console\Commands; class ExampleCommand extends \Illuminate\Console\Command { protected $signature = "example"; public function handle() {} }'
            );

            $files->put(
                join_paths(default_skeleton_path(), 'app', 'Console', 'Commands', 'ExampleCommandTest.php'),
                '<?php namespace App\Console\Commands; class ExampleCommandTest extends \Illuminate\Console\Command { protected $signature = "example-test"; public function handle() {} }'
            );

            $files->put(
                join_paths(default_skeleton_path(), 'app', 'Console', 'Commands', 'ExampleCommandUnitTest.php'),
                '<?php namespace App\Console\Commands; class ExampleCommandUnitTest extends \PHPUnit\Framework\TestCase { public function test_command() { $this->assertTrue(true); } }'
            );

            foreach (ClassLoader::getRegisteredLoaders() as $loader) {
                $loader->addPsr4('App\\', [default_skeleton_path('app')]);
            }

            $app = Testbench::create(default_skeleton_path());
            $events = new EventsDispatcher($app);
            $app->instance('events', $events);

            $kernel = new TestKernel($app, $events);
            $kernel->loadFrom(default_skeleton_path('app', 'Console', 'Commands'));

            $commands = $kernel->getRegisteredCommands();

            $this->assertContains('App\Console\Commands\ExampleCommand', $commands);
            $this->assertContains('App\Console\Commands\ExampleCommandTest', $commands);
            $this->assertNotContains('App\Console\Commands\ExampleCommandUnitTest', $commands);

            Testbench::flushState($this);
        } finally {
            $files->cleanDirectory(default_skeleton_path('app', 'Console', 'Commands'));
        }
    }

    protected $laravel;

    protected function getMockConsole(array $methods)
    {
        $app = $this->laravel = Double::for(ApplicationContract::class, override: true);
        $app->allows('version')->returns('6.0');
        $events = new EventsDispatcher;

        return $this->getMockBuilder(Application::class)->onlyMethods($methods)->setConstructorArgs([
            $app->instance(), $events, 'test-version',
        ])->getMock();
    }
}

#[AsCommand('command-name')]
class CommandWithNoAliasViaAttribute extends Command
{
    //
}
#[AsCommand('command-name', aliases: ['command-alias'])]
class CommandWithAliasViaAttribute extends Command
{
    //
}

class CommandWithNoAliasViaProperty extends Command
{
    public $name = 'command-name';
}

class CommandWithAliasViaProperty extends Command
{
    public $name = 'command-name';
    public $aliases = ['command-alias'];
}

class TestKernel extends Kernel
{
    public $loadedCommands = [];

    public function loadFrom($paths)
    {
        $this->load($paths);
    }

    #[\Override]
    protected function commandClassFromFile(\SplFileInfo $file, string $namespace): string
    {
        return tap(parent::commandClassFromFile($file, $namespace), fn ($command) => $this->loadedCommands[] = $command);
    }

    public function getRegisteredCommands(): array
    {
        return collect($this->getArtisan()->all())->values()->transform(fn ($command) => $command::class)->all();
    }
}
