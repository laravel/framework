<?php

namespace Illuminate\Tests\Foundation\Testing;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Orchestra\Testbench\Concerns\ApplicationTestingHooks;
use Orchestra\Testbench\Foundation\Application as Testbench;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function Orchestra\Testbench\package_path;

class DatabaseTransactionsTest extends TestCase
{
    use ApplicationTestingHooks;
    use DatabaseTransactions;

    protected $connectionsToTransact = ['first', 'second'];

    protected function setUp(): void
    {
        $this->setUpTheApplicationTestingHooks();
    }

    protected function tearDown(): void
    {
        $this->callbackException = null;
        $this->beforeApplicationDestroyedCallbacks = [];

        $this->tearDownTheApplicationTestingHooks();
    }

    protected function refreshApplication()
    {
        $this->app = Testbench::create(
            basePath: package_path('vendor/orchestra/testbench-core/laravel'),
        );

        $this->app['config']->set('database.connections.first', ['driver' => 'sqlite', 'database' => ':memory:']);
        $this->app['config']->set('database.connections.second', ['driver' => 'sqlite', 'database' => ':memory:']);
    }

    public function testTestTransactionIsRolledBack()
    {
        $this->beginDatabaseTransaction();

        $connection = $this->app['db']->connection('first');
        $pdo = $connection->getPdo();

        $this->callBeforeApplicationDestroyedCallbacks();

        $this->assertNull($this->callbackException);
        $this->assertFalse($pdo->inTransaction());
        $this->assertSame(0, $connection->transactionLevel());
    }

    public function testExceptionIsThrownWhenTheTestCommitsItsTransaction()
    {
        $this->beginDatabaseTransaction();

        $first = $this->app['db']->connection('first');
        $second = $this->app['db']->connection('second');
        $secondPdo = $second->getPdo();

        $first->commit();

        $this->callBeforeApplicationDestroyedCallbacks();

        $this->assertInstanceOf(RuntimeException::class, $this->callbackException);
        $this->assertSame(
            'The test transaction on the [first] database connection was ended before the test finished, so anything the test wrote after that was not rolled back. This is usually caused by committing the transaction or by rolling back a transaction that was never started.',
            $this->callbackException->getMessage(),
        );
        $this->assertFalse($secondPdo->inTransaction());
        $this->assertNull($first->getRawPdo());
        $this->assertNull($second->getRawPdo());
    }

    public function testExceptionIsThrownWhenTheTestRollsBackATransactionItNeverStarted()
    {
        $this->beginDatabaseTransaction();

        $this->app['db']->connection('first')->rollBack();
        $this->app['db']->connection('second')->rollBack();

        $this->callBeforeApplicationDestroyedCallbacks();

        $this->assertInstanceOf(RuntimeException::class, $this->callbackException);
        $this->assertStringStartsWith(
            'The test transaction on the [first, second] database connection was ended',
            $this->callbackException->getMessage(),
        );
    }

    public function testNoExceptionIsThrownWhenTheTestPurgesTheConnection()
    {
        $this->beginDatabaseTransaction();

        $this->app['db']->purge('first');

        $this->callBeforeApplicationDestroyedCallbacks();

        $this->assertNull($this->callbackException);
    }
}
