<?php

namespace Illuminate\Tests\Foundation\Testing;

use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Testing\CachedState;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as FoundationTestCase;
use Illuminate\Foundation\Testing\WithCachedConnections;
use Illuminate\Tests\Foundation\Testing\Fixtures\ConsoleKernelSpy;
use Orchestra\Testbench\Concerns\CreatesApplication;
use PDO;
use PHPUnit\Framework\TestCase;
use WeakReference;

final class WithCachedConnectionsTest extends TestCase
{
    protected function tearDown(): void
    {
        CachedState::$cachedConnections = [];
        RefreshDatabaseState::$inMemoryConnections = [];
        RefreshDatabaseState::$migrated = false;
        Container::setInstance(null);

        parent::tearDown();
    }

    public function testConnectionsAreReusedByLaterApplications(): void
    {
        $first = new WithCachedConnectionsTestCase();
        $first->start();
        $first->connection()->statement('create temporary table users (name text)');
        $pdo = $first->connection()->getPdo();
        $first->finish();

        $this->assertNull($first->connection()->getRawPdo());

        $second = new WithCachedConnectionsTestCase();
        $second->start();

        $this->assertNotSame($first->connection(), $second->connection());
        $this->assertSame($pdo, $second->connection()->getRawPdo());
        $this->assertSame(1, $second->connection()->transactionLevel());
    }

    public function testChangesAreRolledBackBetweenTests(): void
    {
        $first = new WithCachedConnectionsTestCase();
        $first->start(function (Connection $connection): void {
            $connection->statement('create table users (name text)');
        });
        $first->connection()->insert("insert into users values ('Taylor')");
        $first->connection()->beginTransaction();
        $first->connection()->insert("insert into users values ('Abigail')");
        $first->finish();

        $second = new WithCachedConnectionsTestCase();
        $second->start();

        $this->assertSame(0, $second->connection()->scalar('select count(*) from users'));
    }

    public function testTransactionsLeftOpenAreRolledBackWhenTheTestEnds(): void
    {
        $test = new WithCachedConnectionsTestCase();
        $test->start();
        $pdo = $test->connection()->getPdo();
        $test->connection()->beginTransaction();
        $test->finish();

        $this->assertFalse($pdo->inTransaction());
    }

    public function testDatabaseIsOnlyMigratedOnceWhenLazilyRefreshed(): void
    {
        RefreshDatabaseState::$migrated = false;

        $kernel = new ConsoleKernelSpy;

        $first = new LazilyRefreshedWithCachedConnectionsTestCase('foo');
        $first->runEnvironment($kernel);

        $second = new LazilyRefreshedWithCachedConnectionsTestCase('foo');
        $second->runEnvironment($kernel);

        $this->assertCount(1, $kernel->calls);
        $this->assertFalse(CachedState::$cachedConnections['testing'][1]->inTransaction());
    }

    public function testConnectionsAreNotReusedWhenTheirConfigurationChanged(): void
    {
        $first = new WithCachedConnectionsTestCase();
        $first->start();
        $pdo = $first->connection()->getPdo();
        $first->finish();

        $second = new WithCachedConnectionsTestCase(['foreign_key_constraints' => true]);
        $second->start();

        $this->assertNotSame($pdo, $second->connection()->getPdo());
    }

    public function testDisconnectingDuringATestStillClosesTheConnection(): void
    {
        $first = new WithCachedConnectionsTestCase();
        $first->start();
        $first->finish();

        $second = new WithCachedConnectionsTestCase();
        $second->start();
        $pdo = WeakReference::create($second->connection()->getRawPdo());

        $this->assertInstanceOf(PDO::class, $pdo->get());

        $second->connection()->disconnect();

        $this->assertNull($pdo->get());
    }

    public function testTestsWithoutTransactionsAreLeftAlone(): void
    {
        $test = new class
        {
            use WithCachedConnections;

            public function start(): void
            {
                $this->restoreCachedConnections();
            }
        };

        $test->start();

        $this->assertSame([], CachedState::$cachedConnections);
    }
}

class LazilyRefreshedWithCachedConnectionsTestCase extends FoundationTestCase
{
    use CreatesApplication, LazilyRefreshDatabase, WithCachedConnections;

    public $mockConsoleOutput = false;

    public function runEnvironment(Kernel $kernel): void
    {
        $this->setUpTheTestEnvironment();

        $this->app->instance(Kernel::class, $kernel);
        $this->app->make('db')->select('select 1');

        $this->tearDownTheTestEnvironment();
    }
}

class WithCachedConnectionsTestCase
{
    use DatabaseTransactions, WithCachedConnections;

    public Container $app;

    private array $callbacks = [];

    public function __construct(array $config = [])
    {
        $manager = new Manager($this->app = new Container());
        $manager->addConnection(['driver' => 'sqlite', 'database' => ':memory:', ...$config]);
        $manager->setEventDispatcher(new Dispatcher($this->app));

        $this->app->instance('db', $manager->getDatabaseManager());
    }

    public function connection(): Connection
    {
        return $this->app->make('db')->connection();
    }

    public function start(?callable $beforeTransaction = null): void
    {
        $this->restoreCachedConnections();

        if ($beforeTransaction) {
            $beforeTransaction($this->connection());
        }

        $this->beginDatabaseTransaction();
    }

    public function finish(): void
    {
        foreach ($this->callbacks as $callback) {
            $callback();
        }

        $this->rollBackCachedConnections();
    }

    protected function beforeApplicationDestroyed(callable $callback): void
    {
        $this->callbacks[] = $callback;
    }
}
