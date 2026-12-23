<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\Kernel;
use Illuminate\Foundation\Events\Terminating;
use Illuminate\Tests\Foundation\Console\Fixtures\CachedCommands\App\Console\Commands\DiscoveredCommand;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\StringInput;

final class KernelTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    public function testItDispatchesTerminatingEvent(): void
    {
        $called = [];
        $app = new Application;
        $events = new Dispatcher($app);
        $app->instance('events', $events);
        $kernel = new Kernel($app, $events);
        $events->listen(function (Terminating $terminating) use (&$called): void {
            $called[] = 'terminating event';
        });
        $app->terminating(function () use (&$called): void {
            $called[] = 'terminating callback';
        });

        $kernel->terminate(new StringInput('tinker'), 0);

        $this->assertSame([
            'terminating event',
            'terminating callback',
        ], $called);
    }

    public function testFindCommandReturnsNullWhenTheCommandDoesNotExist(): void
    {
        $kernel = $this->makeKernel();

        $command = $kernel->findCommand('not-a-real-command');

        $this->assertNull($command);
    }

    public function testFindCommandRetrievesTheCommand(): void
    {
        $kernel = $this->makeKernel();
        $kernel->registerCommand(new KernelTestCommand);

        $command = $kernel->findCommand('kernel-test-command');

        $this->assertInstanceOf(KernelTestCommand::class, $command);
    }

    public function testFindCommandDoesNotResolveOtherLazilyRegisteredCommands(): void
    {
        KernelTestLazyCommand::$constructionAttempts = 0;
        $kernel = $this->makeKernel();
        $artisan = $this->getArtisan($kernel);
        $artisan->resolveCommands([KernelTestLazyCommand::class]);
        $artisan->setContainerCommandLoader();

        $kernel->registerCommand(new KernelTestCommand);

        $command = $kernel->findCommand('kernel-test-command');

        $this->assertInstanceOf(KernelTestCommand::class, $command);
        $this->assertSame(0, KernelTestLazyCommand::$constructionAttempts);

        $command = $kernel->findCommand('kernel-test-lazy-command');
        $this->assertSame(1, KernelTestLazyCommand::$constructionAttempts);
        $this->assertInstanceOf(KernelTestLazyCommand::class, $command);
    }

    public function testFindCommandReturnsTheSameInstanceOnSubsequentCalls(): void
    {
        KernelTestLazyCommand::$constructionAttempts = 0;
        $kernel = $this->makeKernel();
        $artisan = $this->getArtisan($kernel);
        $artisan->resolveCommands([KernelTestLazyCommand::class]);
        $artisan->setContainerCommandLoader();

        $first = $kernel->findCommand('kernel-test-lazy-command');
        $second = $kernel->findCommand('kernel-test-lazy-command');

        $this->assertSame($first, $second);
        $this->assertSame(1, KernelTestLazyCommand::$constructionAttempts);
    }

    public function testClosureCommandsAreOnlyRegisteredWithTheKernelThatDefinedThem(): void
    {
        $kernel = $this->makeKernel();
        $kernel->command('kernel-test-closure-command', fn (): int => 0);

        $this->assertTrue($this->getArtisan($kernel)->has('kernel-test-closure-command'));
        $this->assertFalse($this->getArtisan($this->makeKernel())->has('kernel-test-closure-command'));
    }

    public function testDiscoverCommandsRemembersTheCommandsFoundInTheCommandPaths(): void
    {
        $kernel = $this->makeDiscoveringKernel();

        $this->assertNull($kernel->discoveredCommands());

        $this->discoverCommands($kernel);

        $this->assertSame([DiscoveredCommand::class], $kernel->discoveredCommands());
        $this->assertTrue($this->getArtisan($kernel)->has('discovered-command'));
        $this->assertTrue($this->getArtisan($kernel)->has('route-closure-command'));
    }

    public function testDiscoverCommandsUsesTheGivenDiscoveredCommandsWithoutScanningTheCommandPaths(): void
    {
        $calls = 0;

        Kernel::alwaysUseDiscoveredCommands(function () use (&$calls): array {
            $calls++;

            return [KernelTestCommand::class];
        });

        try {
            $kernel = $this->makeDiscoveringKernel();

            $this->discoverCommands($kernel);
        } finally {
            Kernel::alwaysUseDiscoveredCommands(null);
        }

        $artisan = $this->getArtisan($kernel);

        $this->assertSame(1, $calls);
        $this->assertSame([KernelTestCommand::class], $kernel->discoveredCommands());
        $this->assertTrue($artisan->has('kernel-test-command'));
        $this->assertFalse($artisan->has('discovered-command'));
        $this->assertTrue($artisan->has('route-closure-command'));
        $this->assertSame(
            [realpath(__DIR__.'/Fixtures/CachedCommands').'/App/Console/Commands'],
            (new ReflectionProperty($kernel, 'loadedPaths'))->getValue($kernel),
        );
    }

    public function testRouteClosureCommandsAreRegisteredOnEveryKernelWhenUsingTheDiscoveredCommands(): void
    {
        $first = $this->makeDiscoveringKernel();
        $this->discoverCommands($first);

        Kernel::alwaysUseDiscoveredCommands(fn (): array => $first->discoveredCommands());

        try {
            $second = $this->makeDiscoveringKernel();
            $this->discoverCommands($second);
        } finally {
            Kernel::alwaysUseDiscoveredCommands(null);
        }

        $firstClosure = $this->getArtisan($first)->get('route-closure-command');
        $secondClosure = $this->getArtisan($second)->get('route-closure-command');

        $this->assertTrue($this->getArtisan($second)->has('discovered-command'));
        $this->assertNotSame($firstClosure, $secondClosure);
    }

    public function testCommandsRunInTheGivenApplication(): void
    {
        $kernel = $this->makeKernel();
        $app = new Application;

        $this->assertSame($kernel, $kernel->setApplication($app));
        $this->assertSame($app, $kernel->getApplication());
        $this->assertSame($app, $this->getArtisan($kernel)->getLaravel());
    }

    protected function makeKernel(): Kernel
    {
        $app = new Application;
        $events = new Dispatcher($app);
        $app->instance('events', $events);

        return new Kernel($app, $events);
    }

    protected function makeDiscoveringKernel(): Kernel
    {
        $basePath = realpath(__DIR__.'/Fixtures/CachedCommands');

        $app = new Application($basePath);
        $app->useAppPath($basePath.'/App');
        $events = new Dispatcher($app);
        $app->instance('events', $events);

        Container::setInstance($app);

        return (new Kernel($app, $events))
            ->addCommandPaths([$basePath.'/App/Console/Commands'])
            ->addCommandRoutePaths([$basePath.'/routes/console.php']);
    }

    protected function discoverCommands(Kernel $kernel): void
    {
        (new ReflectionMethod($kernel, 'discoverCommands'))->invoke($kernel);
    }

    protected function getArtisan(Kernel $kernel): mixed
    {
        $method = (new ReflectionClass($kernel))->getMethod('getArtisan');

        return $method->invoke($kernel);
    }
}

class KernelTestCommand extends Command
{
    protected $signature = 'kernel-test-command';

    public function handle(): void
    {
        //
    }
}

#[AsCommand(name: 'kernel-test-lazy-command')]
class KernelTestLazyCommand extends Command
{
    public static int $constructionAttempts = 0;

    public function __construct()
    {
        parent::__construct();

        static::$constructionAttempts++;
    }

    public function handle(): void
    {
        //
    }
}
