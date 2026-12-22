<?php

namespace Illuminate\Tests\Foundation\Testing;

use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel as KernelContract;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\Kernel;
use Illuminate\Foundation\Testing\CachedState;
use Illuminate\Foundation\Testing\WithCachedCommands;
use Illuminate\Tests\Foundation\Console\Fixtures\CachedCommands\App\Console\Commands\DiscoveredCommand;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class WithCachedCommandsTest extends TestCase
{
    protected function tearDown(): void
    {
        CachedState::$cachedCommands = null;
        Kernel::alwaysUseDiscoveredCommands(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    public function testCommandsAreDiscoveredOnceAndStillRegisteredOnLaterApplications(): void
    {
        $first = $this->makeKernel();
        $this->discoverCommands($first);

        $testCase = $this->makeTestCase(Container::getInstance());
        $testCase->setUpWithCachedCommands();

        $this->assertSame([DiscoveredCommand::class], CachedState::$cachedCommands);

        $second = $this->makeKernel();
        $this->discoverCommands($second);

        $this->assertSame(1, $first->loads);
        $this->assertSame(0, $second->loads);
        $this->assertSame([DiscoveredCommand::class], $second->discoveredCommands());
        $this->assertTrue($this->getArtisan($second)->has('discovered-command'));
        $this->assertTrue($this->getArtisan($second)->has('route-closure-command'));
        $this->assertNotSame(
            $this->getArtisan($first)->get('route-closure-command'),
            $this->getArtisan($second)->get('route-closure-command'),
        );

        $testCase->tearDownWithCachedCommands();

        $third = $this->makeKernel();
        $this->discoverCommands($third);

        $this->assertSame(1, $third->loads);
        $this->assertTrue($this->getArtisan($third)->has('discovered-command'));
    }

    public function testCommandsAreNotCachedBeforeTheKernelHasDiscoveredThem(): void
    {
        $this->makeKernel();

        $testCase = $this->makeTestCase(Container::getInstance());
        $testCase->setUpWithCachedCommands();

        $this->assertNull(CachedState::$cachedCommands);

        $kernel = $this->makeKernel();
        $this->discoverCommands($kernel);

        $this->assertSame(1, $kernel->loads);
        $this->assertTrue($this->getArtisan($kernel)->has('discovered-command'));
    }

    protected function makeKernel(): WithCachedCommandsTestKernel
    {
        $basePath = realpath(__DIR__.'/../Console/Fixtures/CachedCommands');

        $app = new Application($basePath);
        $app->useAppPath($basePath.'/App');
        $events = new Dispatcher($app);
        $app->instance('events', $events);

        Container::setInstance($app);

        $kernel = (new WithCachedCommandsTestKernel($app, $events))
            ->addCommandPaths([$basePath.'/App/Console/Commands'])
            ->addCommandRoutePaths([$basePath.'/routes/console.php']);

        $app->instance(KernelContract::class, $kernel);

        return $kernel;
    }

    protected function makeTestCase(Application $app): object
    {
        return new class($app)
        {
            use WithCachedCommands {
                setUpWithCachedCommands as public;
                tearDownWithCachedCommands as public;
            }

            public function __construct(public Application $app)
            {
            }
        };
    }

    protected function discoverCommands(Kernel $kernel): void
    {
        (new ReflectionMethod($kernel, 'discoverCommands'))->invoke($kernel);
    }

    protected function getArtisan(Kernel $kernel)
    {
        return (new ReflectionMethod($kernel, 'getArtisan'))->invoke($kernel);
    }
}

class WithCachedCommandsTestKernel extends Kernel
{
    public int $loads = 0;

    protected function load($paths)
    {
        $this->loads++;

        parent::load($paths);
    }
}
