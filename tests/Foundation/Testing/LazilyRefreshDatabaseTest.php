<?php

declare(strict_types=1);

namespace Illuminate\Tests\Foundation\Testing;

use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Testing\Attributes\WithoutMigrationEvents;
use Illuminate\Foundation\Testing\Concerns\InteractsWithConsole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Tests\Foundation\Testing\Fixtures\ConsoleKernelSpy;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use Orchestra\Testbench\Concerns\ApplicationTestingHooks;
use Orchestra\Testbench\Foundation\Application as Testbench;
use PHPUnit\Framework\TestCase;

use function Orchestra\Testbench\package_path;

class LazilyRefreshDatabaseTest extends TestCase
{
    use ApplicationTestingHooks;
    use InteractsWithConsole;
    use LazilyRefreshDatabase;
    use VerifiesDoubles;

    public $dropViews = false;

    public $dropTypes = false;

    protected $connectionsToTransact = ['testing', 'testing2'];

    protected function setUp(): void
    {
        RefreshDatabaseState::$migrated = false;

        $this->setUpTheApplicationTestingHooks();
        $this->withoutMockingConsoleOutput();

        $config = $this->app->make('config');
        $config->set(
            'database.connections',
            [
                ...$config->get('database.connections'),
                'testing2' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
            ],
        );
    }

    protected function tearDown(): void
    {
        $this->tearDownTheApplicationTestingHooks();

        RefreshDatabaseState::$migrated = false;
    }

    protected function refreshApplication()
    {
        $this->app = Testbench::create(
            basePath: package_path('vendor/orchestra/testbench-core/laravel'),
        );
    }

    public function testDatabaseIsRefreshedOnInteraction()
    {
        $kernel = new ConsoleKernelSpy;
        $this->app->instance(ConsoleKernelContract::class, $kernel);

        $this->refreshDatabase();
        $this->app->make('db')->select('select 1');

        $this->assertSame([
            ['migrate:fresh', ['--drop-views' => false, '--drop-types' => false, '--seed' => false]],
        ], $kernel->calls);
    }

    public function testDatabaseIsNotRefreshedWithoutInteraction()
    {
        $kernel = Double::for(ConsoleKernel::class);
        $this->app->instance(ConsoleKernelContract::class, $kernel);

        $kernel->expects('call')->never();

        $this->refreshDatabase();

        // Some dummy interaction to make sure DB class can be tinkered with
        $this->app->make('db')->getPdo();
    }

    public function testNonDefaultConnectionTriggersRefresh()
    {
        $kernel = new ConsoleKernelSpy;
        $this->app->instance(ConsoleKernelContract::class, $kernel);

        $this->refreshDatabase();

        $this->app->make('db')->connection('testing2')->select('select 1');

        $this->assertSame([
            ['migrate:fresh', ['--drop-views' => false, '--drop-types' => false, '--seed' => false]],
        ], $kernel->calls);
    }

    #[WithoutMigrationEvents]
    public function testMigrationQueriesAreNotDispatchedToTheTestMethod()
    {
        $database = $this->app->make('db');

        $this->app->instance(ConsoleKernelContract::class, new class($database) extends ConsoleKernelSpy
        {
            public function __construct(protected $database)
            {
            }

            public function call($command, array $parameters = [], $outputBuffer = null)
            {
                $this->database->connection('testing')->select('select 2');

                return parent::call($command, $parameters, $outputBuffer);
            }
        });

        $queries = [];

        $database->listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->refreshDatabase();
        $database->connection('testing')->select('select 1');

        $this->assertSame(['select 1'], $queries);
    }
}
